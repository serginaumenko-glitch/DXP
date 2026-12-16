<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\dhp_site\SiteData;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Site footer: about text, link columns from the footer menu, contacts.
 *
 * Footer menu structure: top-level items are column headings (link
 * "route:<nolink>"), their children are the column links.
 */
#[Block(
  id: 'dhp_site_footer',
  admin_label: new TranslatableMarkup('DHP: підвал сайту'),
  category: new TranslatableMarkup('DHP'),
)]
final class FooterBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected readonly SiteData $siteData) {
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
      '#theme' => 'dhp_site_footer',
      '#branding' => $this->siteData->branding($cache),
      '#contacts' => $this->siteData->contacts($cache),
      '#columns' => $this->siteData->menu('footer', $cache),
      '#year' => (new DrupalDateTime())->format('Y'),
    ];
    // The copyright year changes on 1 January.
    $cache->mergeCacheMaxAge(max(60, strtotime('first day of january next year 00:00') - time()));
    $cache->applyTo($build);
    return $build;
  }

}
