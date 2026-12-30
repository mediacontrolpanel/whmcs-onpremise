<section class="mcp-overview">
    {include file="./header.tpl"}
    {if $mcp.available}
        <div class="mcp-live">
            <div class="mcp-card">
                <div class="mcp-row">
                    <h3>Now playing</h3>
                    <span>{$mcp.audience}{if $mcp.capacity > 0} / {$mcp.capacity}{/if} {if $mcp.video}viewers{else}listeners{/if}</span>
                </div>
                <p>{$mcp.track|default:'No title available'|escape}</p>
                {if $mcp.player}
                    <iframe class="{if $mcp.video}mcp-video{else}mcp-audio{/if}" src="{$mcp.player|escape}" title="{if $mcp.video}Video{else}Audio{/if} player" allow="fullscreen" allowfullscreen></iframe>
                {/if}
                {if $mcp.public}<a href="{$mcp.public|escape}" rel="noopener noreferrer" target="_blank">Open public page ↗</a>{/if}
            </div>
            <div class="mcp-card">
                <h3>Recently played</h3>
                {foreach $mcp.history as $entry}
                    <div class="mcp-track">{$entry.title|escape}<small>{$entry.when|escape}</small></div>
                {foreachelse}
                    <p>No recent titles reported by this stream.</p>
                {/foreach}
            </div>
        </div>
    {/if}
    {include file="./usage.tpl"}
</section>
