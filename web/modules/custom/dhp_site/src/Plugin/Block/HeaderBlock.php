<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\dhp_site\SiteData;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Site header: top bar, logo, main menu (mega-menu), search, phone, CTA, drawer.
 */
#[Block(
  id: 'dhp_site_header',
  admin_label: new TranslatableMarkup('DHP: шапка сайту'),
  category: new TranslatableMarkup('DHP'),
)]
final class HeaderBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, private readonly SiteData $siteData) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get(SiteData::class));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $cache = new CacheableMetadata();
    $build = [
      '#theme' => 'dhp_site_header',
      '#branding' => $this->siteData->branding($cache),
      '#contacts' => $this->siteData->contacts($cache),
      '#menu' => $this->siteData->menu('main', $cache),
      '#front_url' => Url::fromRoute('<front>')->toString(),
    ];
    $cache->applyTo($build);
    return $build;
  }

}
