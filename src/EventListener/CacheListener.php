<?php

declare(strict_types=1);

namespace HeimrichHannot\TinySliderBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use HeimrichHannot\TinySliderBundle\Model\TinySliderConfigModel;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpKernel\CacheClearer\CacheClearerInterface;

class CacheListener implements CacheClearerInterface
{
    public const string CACHE_NAMESPACE = 'huh_tiny_slider';

    public function __construct(
        private readonly ParameterBagInterface $parameterBag,
    ) {
    }

    #[AsCallback(table: 'tl_tiny_slider_config', target: 'config.onsubmit')]
    public function onConfigSaveCallback(DataContainer $dc): void
    {
        $configModel = TinySliderConfigModel::findById($dc->id);
        if (!$configModel) {
            return;
        }
        $cache = new FilesystemAdapter(static::CACHE_NAMESPACE, 0, $this->parameterBag->get('kernel.cache_dir'));
        $cache->deleteItem(static::getCacheKey((int) $configModel->id));
    }

    public static function getCacheKey(int $configId): string
    {
        return 'config_' . $configId;
    }

    public function clear($cacheDir): void
    {
        $cache = new FilesystemAdapter(static::CACHE_NAMESPACE, 0, $this->parameterBag->get('kernel.cache_dir'));
        $cache->clear();
    }
}
