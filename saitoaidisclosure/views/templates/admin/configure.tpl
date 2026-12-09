{*
 * Saito AI Disclosure : page de configuration (Modules > Configurer).
 *
 * @author    Troteseil Lucas
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 *}
<form method="post" action="{$saitoaid_action|escape:'html':'UTF-8'}" class="saitoaid-config">

  <div class="panel">
    <div class="panel-heading"><i class="icon-tags"></i> {l s='Mentions IA' mod='saitoaidisclosure'}</div>
    <p class="help-block">
      {l s='Chaque mention se choisit ensuite sur un produit (onglet Modules de la fiche), une image produit, une page CMS ou une catégorie.' mod='saitoaidisclosure'}
      {l s='Pour supprimer une mention, videz son nom et ses textes.' mod='saitoaidisclosure'}
      <a href="{$saitoaid_registry_url|escape:'html':'UTF-8'}">{l s='Voir le registre IA' mod='saitoaidisclosure'}</a>
    </p>

    <table class="table saitoaid-mentions">
      <thead>
        <tr>
          <th>{l s='Nom (administration)' mod='saitoaidisclosure'}</th>
          <th>{l s='Texte affiché aux visiteurs' mod='saitoaidisclosure'}</th>
          <th>{l s='Affichage' mod='saitoaidisclosure'}</th>
          <th>{l s='Icône' mod='saitoaidisclosure'}</th>
          <th>{l s='Hauteur (px)' mod='saitoaidisclosure'}</th>
          <th>{l s='Type de source (IPTC)' mod='saitoaidisclosure'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$saitoaid_mentions item=mention name=rows}
          {assign var=i value=$smarty.foreach.rows.index}
          <tr class="saitoaid-mention-row{if $smarty.foreach.rows.last} saitoaid-mention-new{/if}">
            <td>
              <input type="hidden" name="saitoaid[mentions][{$i|intval}][key]" value="{$mention.key|escape:'html':'UTF-8'}">
              <input type="text" name="saitoaid[mentions][{$i|intval}][label]" value="{$mention.label|escape:'html':'UTF-8'}"
                placeholder="{if $smarty.foreach.rows.last}{l s='Nouvelle mention…' mod='saitoaidisclosure'}{/if}">
              {if $mention.key}<small class="text-muted">{$mention.key|escape:'html':'UTF-8'}</small>{/if}
            </td>
            <td>
              {foreach from=$saitoaid_languages item=lang}
                {assign var=id_lang value=$lang.id_lang|intval}
                <div class="saitoaid-lang">
                  <span class="saitoaid-lang-iso">{$lang.iso_code|escape:'html':'UTF-8'}</span>
                  <input type="text" name="saitoaid[mentions][{$i|intval}][text][{$id_lang}]"
                    value="{if isset($mention.text[$id_lang])}{$mention.text[$id_lang]|escape:'html':'UTF-8'}{/if}">
                </div>
              {/foreach}
            </td>
            <td>
              <select name="saitoaid[mentions][{$i|intval}][display]">
                <option value="both"{if $mention.display == 'both'} selected{/if}>{l s='Icône et texte' mod='saitoaidisclosure'}</option>
                <option value="text"{if $mention.display == 'text'} selected{/if}>{l s='Texte seul' mod='saitoaidisclosure'}</option>
                <option value="icon"{if $mention.display == 'icon'} selected{/if}>{l s='Icône seule (texte en alternatif)' mod='saitoaidisclosure'}</option>
              </select>
            </td>
            <td>
              <select name="saitoaid[mentions][{$i|intval}][icon]" class="saitoaid-icon-select">
                <option value="">{l s='Aucune' mod='saitoaidisclosure'}</option>
                {foreach from=$saitoaid_eu_icons key=icon_key item=icon}
                  <option value="{$icon_key|escape:'html':'UTF-8'}" data-preview="{$saitoaid_icon_base|escape:'html':'UTF-8'}{$icon.file|escape:'html':'UTF-8'}-black.svg"{if $mention.icon == $icon_key} selected{/if}>{$icon.label|escape:'html':'UTF-8'}</option>
                {/foreach}
                <option value="custom"{if $mention.icon == 'custom'} selected{/if}>{l s='Image personnalisée (URL)' mod='saitoaidisclosure'}</option>
              </select>
              <input type="text" name="saitoaid[mentions][{$i|intval}][icon_url]" value="{$mention.icon_url|escape:'html':'UTF-8'}"
                class="saitoaid-icon-url" placeholder="https://… ou /img/cms/icone.svg">
              <img class="saitoaid-icon-preview" src="" alt="" hidden>
            </td>
            <td><input type="number" min="0" max="120" name="saitoaid[mentions][{$i|intval}][size]" value="{$mention.size|intval}" class="saitoaid-small" title="{l s='0 = hauteur générale' mod='saitoaidisclosure'}"></td>
            <td>
              <select name="saitoaid[mentions][{$i|intval}][source]">
                <option value="">{l s='Non précisé' mod='saitoaidisclosure'}</option>
                {foreach from=$saitoaid_sources key=source_key item=source}
                  <option value="{$source_key|escape:'html':'UTF-8'}"{if $mention.source == $source_key} selected{/if}>{$source.label|escape:'html':'UTF-8'}</option>
                {/foreach}
              </select>
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>
    <p><button type="button" class="btn btn-default saitoaid-add-row"><i class="icon-plus"></i> {l s='Ajouter une mention' mod='saitoaidisclosure'}</button></p>
    <p class="help-block">{l s='Le type de source alimente les métadonnées pour les machines (schema.org digitalSourceType). Les icônes de l\'UE sont libres d\'utilisation ; leur usage ne vaut pas conformité à l\'article 50 de l\'AI Act à lui seul.' mod='saitoaidisclosure'}</p>
  </div>

  <div class="panel">
    <div class="panel-heading"><i class="icon-eye"></i> {l s='Affichage' mod='saitoaidisclosure'}</div>
    <div class="form-horizontal">
      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Fiche produit' mod='saitoaidisclosure'}</label>
        <div class="col-lg-9">
          <select name="saitoaid[product_hook]">
            {foreach from=$saitoaid_product_hooks key=hook item=label}
              <option value="{$hook|escape:'html':'UTF-8'}"{if $saitoaid.product_hook == $hook} selected{/if}>{$label|escape:'html':'UTF-8'}</option>
            {/foreach}
          </select>
          <p class="help-block">{l s='Ailleurs dans le thème :' mod='saitoaidisclosure'} <code>{literal}{widget name='saitoaidisclosure'}{/literal}</code>, <code>{literal}{widget name='saitoaidisclosure' entity='product' id=12}{/literal}</code> {l s='ou' mod='saitoaidisclosure'} <code>{literal}{widget name='saitoaidisclosure' mention='ai_generated'}{/literal}</code></p>
        </div>
      </div>
      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Pages CMS et catégories' mod='saitoaidisclosure'}</label>
        <div class="col-lg-9">
          <label class="checkbox-inline"><input type="checkbox" name="saitoaid[cms_enabled]" value="1"{if $saitoaid.cms_enabled} checked{/if}> {l s='Sous le contenu des pages CMS' mod='saitoaidisclosure'} (displayCMSDisputeInformation)</label><br>
          <label class="checkbox-inline"><input type="checkbox" name="saitoaid[category_enabled]" value="1"{if $saitoaid.category_enabled} checked{/if}> {l s='En tête des catégories' mod='saitoaidisclosure'} (displayHeaderCategory)</label>
        </div>
      </div>
      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Étiquettes sur les images' mod='saitoaidisclosure'}</label>
        <div class="col-lg-9">
          <label class="checkbox-inline"><input type="checkbox" name="saitoaid[image_labels]" value="1"{if $saitoaid.image_labels} checked{/if}> {l s='Afficher la mention sur les images produit signalées (fiche, listes, recherche)' mod='saitoaidisclosure'}</label>
          <p class="help-block">{l s='Pas d\'étiquette sur les images de moins de' mod='saitoaidisclosure'} <input type="number" min="0" max="1000" name="saitoaid[image_min_width]" value="{$saitoaid.image_min_width|intval}" class="saitoaid-small"> px {l s='de large (miniatures).' mod='saitoaidisclosure'}</p>
        </div>
      </div>
      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Texte des mentions' mod='saitoaidisclosure'}</label>
        <div class="col-lg-9">
          <input type="number" min="9" max="24" name="saitoaid[font_size]" value="{$saitoaid.font_size|intval}" class="saitoaid-small"> px
          <input type="color" name="saitoaid[color]" value="{$saitoaid.color|escape:'html':'UTF-8'}">
        </div>
      </div>
      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Hauteur des icônes' mod='saitoaidisclosure'}</label>
        <div class="col-lg-9">
          {l s='Sous les contenus' mod='saitoaidisclosure'} <input type="number" min="12" max="120" name="saitoaid[icon_size]" value="{$saitoaid.icon_size|intval}" class="saitoaid-small"> px &nbsp;
          {l s='Sur les images' mod='saitoaidisclosure'} <input type="number" min="12" max="120" name="saitoaid[image_icon_size]" value="{$saitoaid.image_icon_size|intval}" class="saitoaid-small"> px
        </div>
      </div>
      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Icônes de l\'UE' mod='saitoaidisclosure'}</label>
        <div class="col-lg-9">
          {l s='Sous les contenus' mod='saitoaidisclosure'}
          <select name="saitoaid[icon_variant]" class="saitoaid-variant">
            {foreach from=$saitoaid_variants key=variant item=label}<option value="{$variant|escape:'html':'UTF-8'}"{if $saitoaid.icon_variant == $variant} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}
          </select>
          &nbsp; {l s='Sur les images' mod='saitoaidisclosure'}
          <select name="saitoaid[image_variant]" class="saitoaid-variant">
            {foreach from=$saitoaid_variants key=variant item=label}<option value="{$variant|escape:'html':'UTF-8'}"{if $saitoaid.image_variant == $variant} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}
          </select>
          <div class="saitoaid-custom-colors">
            {l s='Fond' mod='saitoaidisclosure'} <input type="color" name="saitoaid[icon_bg_color]" value="{$saitoaid.icon_bg_color|escape:'html':'UTF-8'}">
            {l s='Texte' mod='saitoaidisclosure'} <input type="color" name="saitoaid[icon_text_color]" value="{$saitoaid.icon_text_color|escape:'html':'UTF-8'}">
            <select name="saitoaid[icon_bg_opacity]">
              <option value="100"{if $saitoaid.icon_bg_opacity == 100} selected{/if}>{l s='Fond opaque' mod='saitoaidisclosure'}</option>
              <option value="50"{if $saitoaid.icon_bg_opacity == 50} selected{/if}>{l s='Fond transparent à 50 %' mod='saitoaidisclosure'}</option>
            </select>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-heading"><i class="icon-cogs"></i> {l s='Métadonnées et détection' mod='saitoaidisclosure'}</div>
    <div class="form-horizontal">
      <div class="form-group">
        <label class="control-label col-lg-3">JSON-LD</label>
        <div class="col-lg-9">
          <label class="checkbox-inline"><input type="checkbox" name="saitoaid[jsonld]" value="1"{if $saitoaid.jsonld} checked{/if}> {l s='Publier le type de source (schema.org digitalSourceType) dans les pages signalées' mod='saitoaidisclosure'}</label>
        </div>
      </div>
      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Détection à l\'ajout d\'image' mod='saitoaidisclosure'}</label>
        <div class="col-lg-9">
          <label class="checkbox-inline"><input type="checkbox" name="saitoaid[detect_import]" value="1"{if $saitoaid.detect_import} checked{/if}> {l s='Lire les métadonnées IA des images produit ajoutées (IPTC Digital Source Type, manifeste C2PA)' mod='saitoaidisclosure'}</label>
          <p class="help-block">
            {l s='Image générée par IA :' mod='saitoaidisclosure'}
            <select name="saitoaid[detect_generated]">
              <option value="">{l s='Ne rien poser' mod='saitoaidisclosure'}</option>
              {foreach from=$saitoaid.mentions item=m}<option value="{$m.key|escape:'html':'UTF-8'}"{if $saitoaid.detect_generated == $m.key} selected{/if}>{$m.label|escape:'html':'UTF-8'}</option>{/foreach}
            </select>
            &nbsp; {l s='Image modifiée par IA :' mod='saitoaidisclosure'}
            <select name="saitoaid[detect_modified]">
              <option value="">{l s='Ne rien poser' mod='saitoaidisclosure'}</option>
              {foreach from=$saitoaid.mentions item=m}<option value="{$m.key|escape:'html':'UTF-8'}"{if $saitoaid.detect_modified == $m.key} selected{/if}>{$m.label|escape:'html':'UTF-8'}</option>{/foreach}
            </select>
          </p>
          <p class="help-block">{l s='Le fichier est lu au moment de l\'envoi, avant que PrestaShop ne le ré-encode (ce qui efface ses métadonnées). La détection dépend de l\'outil qui a produit l\'image : beaucoup n\'écrivent aucune métadonnée IA. Elle ne remplace pas un choix manuel.' mod='saitoaidisclosure'}</p>
        </div>
      </div>
    </div>
    <div class="panel-footer">
      <button type="submit" name="submitSaitoAid" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Enregistrer' mod='saitoaidisclosure'}</button>
    </div>
  </div>
</form>
