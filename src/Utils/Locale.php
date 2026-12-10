<?php

declare(strict_types=1);

namespace ideatic\l10n\Utils;

/**
 * Helpers to work with locale codes: their display name, and the locales it can fall back to when it has no
 * translations of its own ('es-AR' -> 'es').
 */
abstract class Locale
{
  /**
   * Regional or minority languages whose speakers read another language better, which ICU does not link: that
   * language is tried at the end of their chain, before the default language of the app. A key with region ('oc-ES')
   * wins over the language one. The pairs without region come from CLDR languageMatching (languageInfo.xml), except
   * ast, an, sc and fur
   * @var array<string, list<string>>
   */
  private const array _LANGUAGE_FALLBACKS = [
    // Spain
    'eu' => ['es'], 'ca' => ['es'], 'gl' => ['es'], 'ast' => ['es'], 'an' => ['es'],
    // Latin America (Guarani, Quechua, Aymara)
    'gn' => ['es-419', 'es'], 'qu' => ['es-419', 'es'], 'ay' => ['es-419', 'es'],
    // France (Breton, Corsican, Occitan) and French creoles (Haitian, Seychellois)
    'br' => ['fr'], 'co' => ['fr'], 'oc' => ['fr'], 'ht' => ['fr'], 'crs' => ['fr'],
    // Occitan of the Aran Valley (Aranese): its speakers read Catalan and Spanish better than French
    'oc-ES' => ['ca', 'es'],
    // Italy (Sardinian, Friulian, Sicilian)
    'sc' => ['it'], 'fur' => ['it'], 'scn' => ['it'],
    // Swiss German, Luxembourgish (its speakers also read French), Romansh
    'gsw' => ['de'], 'lb' => ['de', 'fr'], 'rm' => ['de'],
    // Frisian
    'fy' => ['nl'],
  ];

  /**
   * Fallbacks already computed from the ICU data, by code. They never change, so they are shared during the request
   * @var array<string, list<string>>
   */
  private static array $_fallbacks = [];

  public static function getName(string $locale): string
  {
    if (class_exists(\Locale::class, false)) {
      return \Locale::getDisplayLanguage($locale, 'en');
    } else {
      return $locale;
    }
  }

  /**
   * Gets the locales to try, in order, to show content in the given locale: the locale itself in canonical form first,
   * then the more general ones that can replace it, without duplicates. Accepts '_' or '-' as the separator.
   * E.g.:
   *  getFallbackChain('es_es') returns: ['es-ES', 'es']
   *  getFallbackChain('es-MX') returns: ['es-MX', 'es-419', 'es']
   *  getFallbackChain('ca') returns: ['ca', 'es']
   *  getFallbackChain('pt-AO') returns: ['pt-AO', 'pt-PT', 'pt']
   *  getFallbackChain('zh-TW') returns: ['zh-TW', 'zh-Hant-TW', 'zh-Hant']
   *
   * @return list<string> Empty if the code is not valid
   */
  public static function getFallbackChain(string $locale): array
  {
    $locale = str_replace('_', '-', $locale);

    // intl rejects null bytes (ValueError), and ICU reads an empty code as the default locale
    if ($locale === '' || str_contains($locale, "\0")) {
      return [];
    }

    // A long process can receive many distinct codes: the cache is emptied instead of growing without limit
    if (count(self::$_fallbacks) >= 1000) {
      self::$_fallbacks = [];
    }

    return self::$_fallbacks[$locale] ??= (function () use ($locale): array {
      // Canonical form: language, script, region and variants ('pt-br' -> 'pt-BR'). Extensions are ignored
      $parts = \Locale::parseLocale(str_replace('-', '_', $locale)) ?? [];
      $language = strtolower($parts['language'] ?? '');
      if ($language === '' || $language === 'root' || $language === 'und') {
        return [];
      }
      $script = isset($parts['script']) ? ucfirst(strtolower($parts['script'])) : null;
      $region = isset($parts['region']) ? strtoupper($parts['region']) : null;
      $variants = array_map(strtoupper(...), array_values(array_filter($parts, static fn(string $key): bool => str_starts_with($key, 'variant'), ARRAY_FILTER_USE_KEY)));
      // Only letters and digits in each part: the code can come from outside and is used to find translation files
      // ('es/../x' is not valid)
      if (!ctype_alnum(implode('', [$language, $script, $region, ...$variants]))) {
        return [];
      }
      $chain = [implode('-', array_filter([$language, $script, $region, ...$variants]))];

      // A region that implies a script different from the language one (zh-TW is traditional, zh is simplified)
      // starts from the form with script, to avoid landing on the other script (zh-TW -> zh-Hant-TW -> zh-Hant)
      if ($script === null && $region !== null) {
        // addLikelySubtags() returns false when it fails: then there is no script to add
        $likely = \Locale::getScript(\Locale::addLikelySubtags("{$language}_{$region}") ?: '');
        if ($likely !== '' && $likely !== \Locale::getScript(\Locale::addLikelySubtags($language) ?: '')) {
          $script = $likely;
        }
      }

      // Walk the ICU parents ('pt_AO' -> 'pt_PT' -> 'pt', 'en_AU' -> 'en_001' -> 'en'), or drop the last part when
      // there is no parent. A 'root' parent ends the chain: zh-Hant and sr-Latn do not fall back to zh or sr
      $code = implode('_', array_filter([$language, $script, $region]));
      for ($i = 0; $code !== 'root' && $i < 5; $i++) {
        $chain[] = str_replace('_', '-', $code);

        // Only installed locales are opened: an alias without data such as 'no_NO' hangs \ResourceBundle::create()
        // (ICU 76 and 79), and a locale without data has no parent either. 'res_index' is the ICU index of the
        // installed locales
        $installed = \ResourceBundle::create('res_index', null, false)?->get('InstalledLocales', false)?->get($code, false) !== null;
        $parent = $installed ? \ResourceBundle::create($code, null, false)?->get('%%Parent', false) : null;
        $code = is_string($parent) ? $parent : (str_contains($code, '_') ? substr($code, 0, (int)strrpos($code, '_')) : 'root');
      }

      // Regional languages end in the language their speakers read best (ca-AD -> ca -> es)
      array_push($chain, ...(self::_LANGUAGE_FALLBACKS["{$language}-{$region}"] ?? self::_LANGUAGE_FALLBACKS[$language] ?? []));

      return array_values(array_unique($chain));
    })();
  }
}
