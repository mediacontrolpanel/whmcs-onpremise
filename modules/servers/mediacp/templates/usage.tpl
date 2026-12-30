{if $mcp.available}
    <div class="mcp-card">
        <h3>Usage and limits</h3>
        {foreach $mcp.meters as $meter}
            <div class="mcp-track">
                <div class="mcp-row"><strong>{$meter.label|escape}</strong><span>{$meter.used|escape}{if $meter.limit} / {$meter.limit|escape}{/if}</span></div>
                {if isset($meter.percent)}
                    <progress aria-label="{$meter.label|escape}" value="{$meter.percent}" max="100"></progress>
                {/if}
            </div>
        {/foreach}
    </div>
{/if}
{if !empty($metricStats)}
    <div class="mcp-card table-responsive">
        <h3>Usage billing</h3>
        {include file="$template/clientareaproductusagebilling.tpl"}
    </div>
{/if}
