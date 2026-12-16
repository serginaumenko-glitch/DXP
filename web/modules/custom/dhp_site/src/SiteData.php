<?php

declare(strict_types=1);

namespace Drupal\dhp_site;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Menu\MenuActiveTrailInterface;
use Drupal\Core\Menu\MenuLinkTreeInterface;
use Drupal\Core\Menu\MenuTreeParameters;
use Drupal\Core\Url;
use Drupal\file\FileInterface;
use Drupal\link\LinkItemInterface;
use Drupal\media\MediaInterface;
use Drupal\menu_link_content\MenuLinkContentInterface;

/**
 * Template-ready site data: company contacts and menu trees.
 *
 * Returns plain arrays for Twig/SDC props. Every method adds its cache
 * dependencies to the given CacheableMetadata.
 */
final class SiteData {

  /**
   * The contacts page.
   */
  public const CONTACTS_PATH = '/contacts';

  /**
   * Anchor of the request form on the contacts page.
   */
  public const REQUEST_ANCHOR = 'request';

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly MenuLinkTreeInterface $menuTree,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly MenuActiveTrailInterface $activeTrail,
  ) {}

  /**
   * Company contacts from dhp_site.contacts.
   *
   * @return array<string, mixed>
   *   Contacts with ready-made tel: links.
   */
  public function contacts(CacheableMetadata $cache): array {
    $config = $this->configFactory->get('dhp_site.contacts');
    $cache->addCacheableDependency($config);

    $phone = fn(string $label): array => ['label' => $label, 'tel' => self::telUri($label)];
    $locations = array_values(array_filter(
      (array) $config->get('locations'),
      fn($l) => !empty($l['label']),
    ));

    return [
      'main_phone' => $phone((string) $config->get('main_phone')),
      'extra_phones' => array_map($phone, (array) $config->get('extra_phones')),
      'email' => (string) $config->get('email'),
      'viber' => (string) $config->get('viber'),
      'telegram' => (string) $config->get('telegram'),
      'locations' => $locations,
      'address_line' => implode(' · ', array_column($locations, 'label')),
      'footer_text' => (string) $config->get('footer_text'),
      'trademark_text' => (string) $config->get('trademark_text'),
    ];
  }

  /**
   * Site name and slogan from system.site.
   *
   * @return array{name: string, slogan: string}
   *   Branding texts.
   */
  public function branding(CacheableMetadata $cache): array {
    $config = $this->configFactory->get('system.site');
    $cache->addCacheableDependency($config);
    return [
      'name' => (string) $config->get('name'),
      'slogan' => (string) $config->get('slogan'),
    ];
  }

  /**
   * A menu as a two-level array for templates.
   *
   * @return list<array<string, mixed>>
   *   Top-level items, each with 'below' children.
   */
  public function menu(string $menu_name, CacheableMetadata $cache, int $depth = 2): array {
    $parameters = (new MenuTreeParameters())
      ->setMaxDepth($depth)
      ->onlyEnabledLinks();
    $parameters->setActiveTrail($this->activeTrail->getActiveTrailIds($menu_name));

    $tree = $this->menuTree->load($menu_name, $parameters);
    $tree = $this->menuTree->transform($tree, [
      ['callable' => 'menu.default_tree_manipulators:checkAccess'],
      ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
    ]);

    $cache->addCacheTags(['config:system.menu.' . $menu_name]);
    $cache->addCacheContexts(['route.menu_active_trails:' . $menu_name]);

    return $this->buildItems($tree, $cache);
  }

  /**
   * Converts menu tree elements to arrays.
   *
   * @param \Drupal\Core\Menu\MenuLinkTreeElement[] $tree
   *   Menu tree elements.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability of the items.
   *
   * @return list<array<string, mixed>>
   *   Items.
   */
  private function buildItems(array $tree, CacheableMetadata $cache): array {
    $items = [];
    foreach ($tree as $element) {
      if ($element->access !== NULL) {
        $cache->addCacheableDependency($element->access);
        if (!$element->access->isAllowed()) {
          continue;
        }
      }
      $link = $element->link;
      $url = $link->getUrlObject();
      $item = [
        'title' => (string) $link->getTitle(),
        'url' => $this->urlString($url, $cache),
        'description' => (string) $link->getDescription(),
        'active' => $element->inActiveTrail,
        'image' => NULL,
        'overview_label' => '',
        'promo' => NULL,
        'below' => $element->subtree ? $this->buildItems($element->subtree, $cache) : [],
      ];

      $entity = $this->menuLinkEntity($link->getPluginDefinition());
      if ($entity) {
        $cache->addCacheableDependency($entity);
        $item = $this->addExtras($item, $entity, $cache);
      }
      $items[] = $item;
    }
    return $items;
  }

  /**
   * Adds the dhp_* base field values of a menu link.
   *
   * @param array<string, mixed> $item
   *   The item.
   * @param \Drupal\menu_link_content\MenuLinkContentInterface $entity
   *   The menu link content entity.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   *
   * @return array<string, mixed>
   *   The item with image, overview label and promo.
   */
  private function addExtras(array $item, MenuLinkContentInterface $entity, CacheableMetadata $cache): array {
    $media = $entity->get('dhp_image')->entity;
    if ($media instanceof MediaInterface) {
      $cache->addCacheableDependency($media);
      $file = $media->get('field_media_image')->entity;
      if ($file instanceof FileInterface) {
        $style = $this->entityTypeManager->getStorage('image_style')->load('thumbnail');
        $item['image'] = $style
          ? $style->buildUrl($file->getFileUri())
          : $file->createFileUrl();
      }
    }

    $item['overview_label'] = (string) $entity->get('dhp_overview_label')->value;

    $promo_title = (string) $entity->get('dhp_promo_title')->value;
    $promo_field = $entity->get('dhp_promo_link');
    $promo_link = $promo_field->isEmpty() ? NULL : $promo_field->first();
    $promo_link = $promo_link instanceof LinkItemInterface ? $promo_link : NULL;
    if ($promo_title !== '' || $promo_link) {
      $item['promo'] = [
        'eyebrow' => (string) $entity->get('dhp_promo_eyebrow')->value,
        'title' => $promo_title,
        'link_title' => $promo_link ? (string) $promo_link->get('title')->getValue() : '',
        'url' => $promo_link ? $this->urlString($promo_link->getUrl(), $cache) : '',
      ];
    }
    return $item;
  }

  /**
   * Loads the menu_link_content entity behind a menu link plugin.
   *
   * @param array<string, mixed> $definition
   *   The plugin definition.
   */
  private function menuLinkEntity(array $definition): ?MenuLinkContentInterface {
    $id = $definition['metadata']['entity_id'] ?? NULL;
    if (!$id) {
      return NULL;
    }
    $entity = $this->entityTypeManager->getStorage('menu_link_content')->load($id);
    return $entity instanceof MenuLinkContentInterface ? $entity : NULL;
  }

  /**
   * Generates a URL string and collects its cacheability.
   */
  private function urlString(Url $url, CacheableMetadata $cache): string {
    $generated = $url->toString(TRUE);
    $cache->addCacheableDependency($generated);
    return $generated->getGeneratedUrl();
  }

  /**
   * The request form on the contacts page («Залишити заявку» links).
   *
   * @param array<string, string> $query
   *   Prefill for the form, e.g. ['product' => 'OptiFlex Pro B'].
   */
  public static function requestUrl(array $query = []): string {
    return self::CONTACTS_PATH . ($query ? '?' . UrlHelper::buildQuery($query) : '') . '#' . self::REQUEST_ANCHOR;
  }

  /**
   * Builds a tel: URI from a displayed phone number.
   */
  public static function telUri(string $phone): string {
    $digits = preg_replace('/[^\d+]/', '', $phone) ?? '';
    return $digits === '' ? '' : 'tel:' . $digits;
  }

}
