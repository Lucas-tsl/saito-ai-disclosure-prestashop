{*
 * Saito AI Disclosure : Personnaliser > Saito > Registre IA.
 *
 * @author    Troteseil Lucas
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 *}
<div class="panel">
  <div class="panel-heading">
    <i class="icon-list"></i> {l s='Registre IA' mod='saitoaidisclosure'}
    <span class="badge">{$saitoaid_total|intval}</span>
    <span class="panel-heading-action">
      {* btn-group : sans lui, le thème empile les boutons au même endroit. *}
      <span class="btn-group">
        <a class="btn btn-default" href="{$saitoaid_export_url|escape:'html':'UTF-8'}"><i class="icon-download"></i> {l s='Exporter en CSV' mod='saitoaidisclosure'}</a>
        <a class="btn btn-default" href="{$saitoaid_config_url|escape:'html':'UTF-8'}"><i class="icon-cogs"></i> {l s='Mentions' mod='saitoaidisclosure'}</a>
      </span>
    </span>
  </div>

  {if $saitoaid_counts}
    <p>
      {foreach from=$saitoaid_counts item=count name=counts}
        <a href="{$saitoaid_base_url|escape:'html':'UTF-8'}&amp;saitoaid_mention={$count.key|escape:'url'}">{$count.label|escape:'html':'UTF-8'}</a> : <strong>{$count.count|intval}</strong>{if !$smarty.foreach.counts.last} &nbsp;·&nbsp; {/if}
      {/foreach}
    </p>
  {/if}

  <form method="get" action="index.php" class="form-inline saitoaid-filters">
    <input type="hidden" name="controller" value="AdminSaitoAiDisclosureRegistry">
    <input type="hidden" name="token" value="{$smarty.get.token|escape:'html':'UTF-8'}">
    <select name="saitoaid_type" class="form-control">
      <option value="">{l s='Tous les contenus' mod='saitoaidisclosure'}</option>
      {foreach from=$saitoaid_types key=key item=label}<option value="{$key|escape:'html':'UTF-8'}"{if $saitoaid_filters.type == $key} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}
    </select>
    <select name="saitoaid_mention" class="form-control">
      <option value="">{l s='Toutes les mentions' mod='saitoaidisclosure'}</option>
      {foreach from=$saitoaid_choices key=key item=label}<option value="{$key|escape:'html':'UTF-8'}"{if $saitoaid_filters.mention == $key} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}
    </select>
    <select name="saitoaid_origin" class="form-control">
      <option value="">{l s='Toutes les origines' mod='saitoaidisclosure'}</option>
      {foreach from=$saitoaid_origins key=key item=label}<option value="{$key|escape:'html':'UTF-8'}"{if $saitoaid_filters.origin == $key} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}
    </select>
    <button type="submit" class="btn btn-default"><i class="icon-filter"></i> {l s='Filtrer' mod='saitoaidisclosure'}</button>
  </form>

  {if $saitoaid_rows}
    <table class="table">
      <thead>
        <tr>
          <th>{l s='Contenu' mod='saitoaidisclosure'}</th>
          <th>{l s='Type' mod='saitoaidisclosure'}</th>
          <th>{l s='Mention' mod='saitoaidisclosure'}</th>
          <th>{l s='Origine' mod='saitoaidisclosure'}</th>
          <th>{l s='Date' mod='saitoaidisclosure'}</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$saitoaid_rows item=row}
          <tr>
            <td>{if $row.edit}<a href="{$row.edit|escape:'html':'UTF-8'}">{$row.name|escape:'html':'UTF-8'}</a>{else}{$row.name|escape:'html':'UTF-8'}{/if}</td>
            <td>{$row.type_label|escape:'html':'UTF-8'}</td>
            <td>{$row.mention|escape:'html':'UTF-8'}</td>
            <td>{$row.origin|escape:'html':'UTF-8'}</td>
            <td>{$row.date|escape:'html':'UTF-8'}</td>
          </tr>
        {/foreach}
      </tbody>
    </table>
    {if $saitoaid_pages > 1}
      <ul class="pagination">
        {section name=p start=1 loop=$saitoaid_pages+1}
          <li{if $smarty.section.p.index == $saitoaid_page} class="active"{/if}><a href="{$saitoaid_base_url|escape:'html':'UTF-8'}{$saitoaid_query|escape:'html':'UTF-8'}&amp;saitoaid_page={$smarty.section.p.index|intval}">{$smarty.section.p.index|intval}</a></li>
        {/section}
      </ul>
    {/if}
  {else}
    <p class="alert alert-info">{l s='Aucun contenu signalé pour ces filtres.' mod='saitoaidisclosure'}</p>
  {/if}
</div>

<div class="panel">
  <div class="panel-heading"><i class="icon-search"></i> {l s='Images existantes' mod='saitoaidisclosure'}</div>
  <p>{l s='Lit les métadonnées IA (IPTC, C2PA) des images produit déjà en ligne et pose la mention réglée dans la configuration. Les images déjà signalées ne sont pas modifiées.' mod='saitoaidisclosure'}</p>
  <p class="help-block">{l s='PrestaShop ré-encode les images à l\'envoi et efface en général leurs métadonnées : cette analyse ne trouve donc le plus souvent rien sur les images anciennes. Signalez-les à la main depuis la fiche produit.' mod='saitoaidisclosure'}</p>
  <form method="post" action="{$saitoaid_base_url|escape:'html':'UTF-8'}">
    <input type="hidden" name="saitoaid_scan_offset" value="{if isset($saitoaid_scan_next)}{$saitoaid_scan_next|intval}{else}0{/if}">
    <button type="submit" name="submitSaitoAidScan" class="btn btn-default">
      <i class="icon-search"></i>
      {if isset($saitoaid_scan_next)}{l s='Analyser le lot suivant' mod='saitoaidisclosure'}{else}{l s='Analyser les images produit' mod='saitoaidisclosure'}{/if}
    </button>
  </form>
</div>
