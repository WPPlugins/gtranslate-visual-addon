<?php
/** Local, generic limits. This file has no knowledge of licenses or billing. */
if (!defined('ABSPATH')) exit;

function gt_addon_authorized_translations() {
    $view=[];$language_limit=max(1,(int)gt_addon_max_languages());$remaining=max(0,(int)gt_addon_max_strings());$used=0;
    // Preserve canonical language order and original array keys; never write options.
    foreach(gt_addon_get_languages() as $lang=>$label) {
        $all=get_option('gt_addon_translations_'.$lang,[]);
        if(!is_array($all)||!$all||$used>=$language_limit||$remaining<=0)continue;
        $view[$lang]=array_slice($all,0,$remaining,true);$remaining-=count($view[$lang]);$used++;
    }
    return $view;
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
