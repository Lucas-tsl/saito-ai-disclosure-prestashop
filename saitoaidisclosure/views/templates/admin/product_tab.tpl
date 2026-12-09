{*
 * Saito AI Disclosure : onglet Modules de la fiche produit.
 *
 * @author    Troteseil Lucas
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 *}
<div class="saitoaid-product panel">
  <input type="hidden" name="saitoaid_present" value="1">
  <h3>{l s='Mention IA' mod='saitoaidisclosure'}</h3>

  {if !$saitoaid_choices}
    <div class="alert alert-warning">
      {l s='Aucune mention n\'est définie.' mod='saitoaidisclosure'}
      <a href="{$saitoaid_config_url|escape:'html':'UTF-8'}">{l s='Créer des mentions' mod='saitoaidisclosure'}</a>
    </div>
  {else}
    <div class="form-group">
      <label for="saitoaid_product">{l s='Textes du produit (description, résumé)' mod='saitoaidisclosure'}</label>
      <select id="saitoaid_product" name="saitoaid_product" class="form-control">
        <option value="">{l s='Aucune mention' mod='saitoaidisclosure'}</option>
        {foreach from=$saitoaid_choices key=key item=label}
          <option value="{$key|escape:'html':'UTF-8'}"{if $saitoaid_product_mention == $key} selected{/if}>{$label|escape:'html':'UTF-8'}</option>
        {/foreach}
      </select>
    </div>

    {if $saitoaid_images}
      <label>{l s='Images du produit' mod='saitoaidisclosure'}</label>
      <div class="saitoaid-product-images">
        {foreach from=$saitoaid_images item=image}
          <div class="saitoaid-product-image">
            <img src="{$image.thumb|escape:'html':'UTF-8'}" alt="" width="98" height="98" loading="lazy">
            {if $image.cover}<span class="label label-info">{l s='Couverture' mod='saitoaidisclosure'}</span>{/if}
            <select name="saitoaid_image[{$image.id|intval}]" class="form-control">
              <option value="">{l s='Aucune mention' mod='saitoaidisclosure'}</option>
              {foreach from=$saitoaid_choices key=key item=label}
                <option value="{$key|escape:'html':'UTF-8'}"{if $image.mention == $key} selected{/if}>{$label|escape:'html':'UTF-8'}</option>
              {/foreach}
            </select>
          </div>
        {/foreach}
      </div>
      <p class="help-block">{l s='Les images ajoutées à l\'instant apparaissent ici après l\'enregistrement du produit.' mod='saitoaidisclosure'}</p>
    {/if}
  {/if}
</div>
<style>
  .saitoaid-product-images { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 8px; }
  .saitoaid-product-image { width: 160px; display: flex; flex-direction: column; gap: 6px; align-items: flex-start; }
  .saitoaid-product-image img { width: 98px; height: 98px; object-fit: contain; border: 1px solid #ddd; background: #fff; }
</style>
