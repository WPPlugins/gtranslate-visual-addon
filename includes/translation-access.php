<?php
/** Local, generic limits. This file has no knowledge of licenses or billing. */
if (!defined('ABSPATH')) exit;

function gt_addon_authorized_translations() {
    $view=[];$language_limit=max(1,(int)gt_addon_max_languages());$remaining=max(0,(int)gt_addon_max_strings());$used=0;
    $languages=gt_addon_get_languages();
    // Load every language option in one query, including the ones that do not exist.
    wp_prime_option_caches(array_map(static function($lang){return 'gt_addon_translations_'.$lang;},array_keys($languages)));
    // Preserve canonical language order and original array keys; never write options.
    foreach($languages as $lang=>$label) {
        $all=get_option('gt_addon_translations_'.$lang,[]);
        if(!is_array($all)||!$all||$used>=$language_limit||$remaining<=0)continue;
        $view[$lang]=array_slice($all,0,$remaining,true);$remaining-=count($view[$lang]);$used++;
    }
    return $view;
}

/**
 * Run a read-modify-write of translation options without overlapping another writer.
 *
 * Uses a database named lock. If the database cannot provide one, the write runs as before.
 * A request that ends inside the callback releases the lock when its connection closes.
 *
 * @return mixed Callback result, or WP_Error if another writer kept the lock too long.
 */
function gt_addon_with_translation_lock(callable $write) {
    global $wpdb;
    // Lock names are shared by the whole database server: scope them to this site.
    $name='gt_addon_'.md5(DB_NAME.'|'.$wpdb->options);
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Named database lock; it must not be cached.
    $locked=$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,%d)',$name,10));
    if('0'===(string)$locked)return new WP_Error('translation_busy',__('Another save is in progress. Please try again.','gtranslate-visual-addon'));
    // Values cached before the lock may be stale.
    $keys=array_map(static function($lang){return 'gt_addon_translations_'.$lang;},array_keys(gt_addon_get_languages()));
    $keys[]='alloptions';$keys[]='notoptions';
    wp_cache_delete_multiple($keys,'options');
    try {
        return $write();
    } finally {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Releases the named lock; it must not be cached.
        if('1'===(string)$locked)$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$name));
    }
}

/** Return the complete merged storage value, preserving entries outside the view. */
function gt_addon_merge_permitted_translations($lang,array $incoming) {
    if(!isset(gt_addon_get_languages()[$lang]))return new WP_Error('invalid_language',__('Invalid language','gtranslate-visual-addon'));
    $view=gt_addon_authorized_translations();$all=get_option('gt_addon_translations_'.$lang,[]);$all=is_array($all)?$all:[];
    if(!isset($view[$lang])&&count($view)>=max(1,(int)gt_addon_max_languages()))return new WP_Error('language_limit',__('Language limit reached.','gtranslate-visual-addon'));
    $new=0;
    foreach($incoming as $key=>$value) {
        if(!is_scalar($value)||!is_scalar($key)||trim((string)$key)===''||trim((string)$value)==='')return new WP_Error('invalid_translation',__('Invalid translation.','gtranslate-visual-addon'));
        if(array_key_exists($key,$all) && !array_key_exists($key,$view[$lang]??[]))return new WP_Error('translation_limit',__('This translation is outside the available set.','gtranslate-visual-addon'));
        if(!array_key_exists($key,$all))$new++;
    }
    if(array_sum(array_map('count',$view))+$new>max(0,(int)gt_addon_max_strings()))return new WP_Error('translation_limit',__('Translation limit reached.','gtranslate-visual-addon'));
    foreach($incoming as $key=>$value)$all[$key]=$value;
    return $all;
}
