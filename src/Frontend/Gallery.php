<?php

declare(strict_types=1);

/*
 * Copyright (c) 2022 Heimrich & Hannot GmbH
 *
 * @license LGPL-3.0-or-later
 */

namespace HeimrichHannot\TinySliderBundle\Frontend;

use Contao\Config;
use Contao\Controller;
use Contao\File;
use Contao\FilesModel;
use Contao\Frontend;
use Contao\FrontendTemplate;
use Contao\FrontendUser;
use Contao\Model;
use Contao\StringUtil;
use Contao\System;
use Contao\Validator;
use HeimrichHannot\TinySliderBundle\Event\AfterGalleryGetImagesBodyEvent;
use HeimrichHannot\TinySliderBundle\Model\TinySliderConfigModel;
use Symfony\Component\HttpFoundation\Request;

class Gallery extends Frontend
{
    /**
     * Current record.
     *
     * @var array
     */
    protected $data = [];

    /**
     * Current record.
     *
     * @var Model
     */
    protected $settings;

    /**
     * Files object.
     *
     * @var FilesModel
     */
    protected $files;

    /**
     * Template.
     *
     * @var string
     */
    protected $strTemplate = 'ce_tiny_slider';

    public function __construct($objSettings)
    {
        parent::__construct();
        $this->data = $objSettings->row();
        $this->settings = $objSettings;

        $this->Template = new FrontendTemplate($this->strTemplate);
        $this->getFiles();
    }

    /**
     * Return an object property.
     *
     * @param string $key
     */
    #[\Override]
    public function __get($key)
    {
        return $this->data[$key] ?? parent::__get($key);
    }

    /**
     * Set an object property.
     *
     * @param string $key
     */
    public function __set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    /**
     * Check whether a property is set.
     *
     * @param string $key
     *
     * @return bool
     */
    public function __isset(string $key)
    {
        return isset($this->data[$key]);
    }

    public static function createSettings(array $arrData, TinySliderConfigModel $objConfig)
    {
        Controller::loadDataContainer('tl_tiny_slider_spread');
        $objSettings = $objConfig;

        foreach ($arrData as $key => $value) {
            if (!str_starts_with((string) $key, 'tinySlider')) {
                continue;
            }
            $arrData = &$GLOBALS['TL_DCA']['tl_tinyslider_spread']['fields'][$key];

            if ($arrData['eval']['multiple'] || $key === 'tinySliderOrderSRC') {
                $value = StringUtil::deserialize($value, true);
            }
            $objSettings->{$key} = $value;
        }

        return $objSettings;
    }

    public function parse()
    {
        $this->Template->images = $this->getImages();

        return $this->Template->parse();
    }

    public function getImages()
    {
        $images = [];
        $auxDate = [];
        $files = $this->files;

        if ($files === null) {
            return '';
        }

        // Get all images
        while ($files->next()) {
            // Continue if the files has been processed or does not exist
            if (isset($images[$files->path])) {
                continue;
            }
            if (!file_exists(System::getContainer()->getParameter('kernel.project_dir') . '/' . $files->path)) {
                continue;
            }
            // Single files
            if ($files->type === 'file') {
                if (false === ($image = $this->prepareImage($files->current()))) {
                    continue;
                }

                $images[$files->path] = $image;

                $auxDate[] = $image['file']->mtime;
            } // Folders
            else {
                $subFiles = System::getContainer()->get('contao.framework')->getAdapter(FilesModel::class)->findByPid($files->uuid);

                if ($subFiles === null) {
                    continue;
                }

                while ($subFiles->next()) {
                    // Continue if the files has been processed or does not exist
                    if (isset($images[$subFiles->path])) {
                        continue;
                    }
                    if (!file_exists(System::getContainer()->getParameter('kernel.project_dir') . '/' . $subFiles->path)) {
                        continue;
                    }
                    // Skip subfolders
                    if ($subFiles->type === 'folder') {
                        continue;
                    }

                    if (false === ($image = $this->prepareImage($subFiles->current()))) {
                        continue;
                    }

                    $images[$subFiles->path] = $image;

                    $auxDate[] = $image['file']->mtime;
                }
            }
        }

        // all files do not exist (maybe moved or deleted by FTP or else)
        if ($images === []) {
            return '';
        }

        // Sort array
        switch ($this->tinySliderSortBy) {
            case 'name_asc':
                uksort($images, basename_natcasecmp(...));

                break;

            case 'name_desc':
                uksort($images, basename_natcasercmp(...));

                break;

            case 'date_asc':
                array_multisort($images, SORT_NUMERIC, $auxDate, SORT_ASC);

                break;

            case 'date_desc':
                array_multisort($images, SORT_NUMERIC, $auxDate, SORT_DESC);

                break;

            case 'meta':
            // Backwards compatibility
            case 'custom':
                if ($this->tinySliderOrderSRC !== '') {
                    $tmp = StringUtil::deserialize($this->tinySliderOrderSRC);

                    if (!empty($tmp) && \is_array($tmp)) {
                        // Remove all values
                        $arrOrder = array_map(
                            static function (): void {
                            },
                            array_flip($tmp),
                        );

                        // Move the matching elements to their position in $arrOrder
                        foreach ($images as $k => $v) {
                            if (\array_key_exists($v['uuid'], $arrOrder)) {
                                $arrOrder[$v['uuid']] = $v;
                                unset($images[$k]);
                            }
                        }

                        // Append the left-over images at the end
                        if ($images !== []) {
                            $arrOrder = array_merge($arrOrder, array_values($images));
                        }

                        // Remove empty (unreplaced) entries
                        $images = array_values(array_filter($arrOrder));
                        unset($arrOrder);
                    }
                }

                break;

            case 'random':
                shuffle($images);

                break;
        }

        $images = array_values($images);

        // Limit the total number of items (see #2652)
        if ($this->tinySliderNumberOfItems > 0) {
            $images = \array_slice($images, 0, $this->tinySliderNumberOfItems);
        }

        $offset = 0;
        $total = \count($images);
        $limit = $total;

        $intMaxWidth = System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest(System::getContainer()->get('request_stack')->getCurrentRequest() ?? Request::create('')) ? floor(640 / $total) : (Config::get('maxImageWidth') > 0 ? floor(Config::get('maxImageWidth') / $total) : null);
        $body = [];

        $strTemplate = 'tiny_slider_gallery_default';

        // Custom template
        if (!empty($this->tinySlidergalleryTpl)) {
            $request = System::getContainer()->get('request_stack')->getCurrentRequest();

            if ($request && System::getContainer()->get('contao.routing.scope_matcher')->isFrontendRequest($request)) {
                $strTemplate = $this->tinySlidergalleryTpl;
            }
        }

        $objTemplate = new FrontendTemplate($strTemplate);

        $objTemplate->setData($this->data);

        $this->Template->setData($this->data);
        $this->Template->class .= ' ' . System::getContainer()->get(\HeimrichHannot\TinySliderBundle\Util\Config::class)->getCssClass($this->settings) . ' tiny-slider';

        $figureBuilder = System::getContainer()
            ->get('contao.image.studio')
            ->createFigureBuilder()
            ->setSize($this->tinySliderSize ?? $intMaxWidth)
            ->setLightboxGroupIdentifier('lightbox[lb' . $this->id . ']')
            ->enableLightbox((bool) $this->tinySliderFullsize)
        ;

        for ($i = $offset; $i < $limit; ++$i) {
            $figure = $figureBuilder
                ->fromFilesModel($images[$i]['model'])
                ->build()
            ;

            $imageTemplate = new FrontendTemplate('image');
            $figure->applyLegacyTemplateData($imageTemplate);

            $body[$i] = $imageTemplate->parse();
        }

        $event = System::getContainer()->get('event_dispatcher')->dispatch(
            new AfterGalleryGetImagesBodyEvent($body, $images),
            AfterGalleryGetImagesBodyEvent::NAME,
        );

        $objTemplate->body = $event->getBody();
        $objTemplate->headline = $this->headline; // see #1603

        return $objTemplate->parse();
    }

    protected function getFiles(): string|null
    {
        // Use the home directory of the current user as file source
        if ($this->tinySliderUseHomeDir && System::getContainer()->get('security.helper')->isGranted('ROLE_MEMBER')) {
            $this->import(FrontendUser::class, 'User');

            if ($this->User->assignDir && $this->User->homeDir) {
                $this->tinySliderMultiSRC = [$this->User->homeDir];
            }
        }
        else {
            $this->tinySliderMultiSRC = StringUtil::deserialize($this->tinySliderMultiSRC);
        }

        // Return if there are no files
        if (!\is_array($this->tinySliderMultiSRC) || $this->tinySliderMultiSRC === []) {
            return '';
        }

        // Get the file entries from the database
        $this->files = System::getContainer()->get('contao.framework')->getAdapter(FilesModel::class)->findMultipleByUuids($this->tinySliderMultiSRC);

        if ($this->files === null) {
            if (!Validator::isUuid($this->tinySliderMultiSRC[0])) {
                return '<p class="error">' . $GLOBALS['TL_LANG']['ERR']['version2format'] . '</p>';
            }

            return '';
        }

        return null;
    }

    /**
     * Prepare data for image template.
     *
     * @return array|bool The image data as array for the image template, or false if invalid image
     */
    protected function prepareImage(FilesModel $model): array|false
    {
        global $objPage;

        $file = new File($model->path);

        if (!$file->isGdImage) {
            return false;
        }

        $arrMeta = $this->getMetaData($model->meta, $objPage->language);

        // Use the file name as title if none is given
        if (!isset($arrMeta['title']) || $arrMeta['title'] === '') {
            $arrMeta['title'] = StringUtil::specialchars($file->basename);
        }

        return [
            'id' => $model->id,
            'uuid' => $model->uuid,
            'name' => $file->basename,
            'file' => $file,
            'model' => $model,
            'singleSRC' => $model->path,
            'alt' => $arrMeta['alt'] ?? '',
            'imageUrl' => $arrMeta['link'] ?? '',
            'caption' => $arrMeta['caption'] ?? '',
            'title' => $arrMeta['title'] ?? '',
        ];
    }
}
