{literal}
<style>
.mcp-overview{color:#162a41;text-align:left;overflow-wrap:anywhere;line-height:1.5}
.mcp-overview .mcp-row{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px}
.mcp-overview .mcp-hero{padding:24px;background:linear-gradient(115deg,#112339,#17485a);color:white;border-radius:14px}
.mcp-overview .mcp-hero strong{display:block;font-size:1.55em;margin:4px 0 8px}
.mcp-overview .mcp-type{text-transform:uppercase;font-size:.8em;letter-spacing:.12em;color:#9ce6e0}
.mcp-overview .mcp-login{background:#95efe1;color:#102c38;border-radius:8px;padding:10px 16px;font-weight:600;text-decoration:none}
.mcp-overview .mcp-login:hover{background:white}
.mcp-overview .mcp-state:before{content:"";display:inline-block;width:9px;height:9px;margin-right:7px;border-radius:50%;background:#ffc580}
.mcp-overview .mcp-on:before{background:#66e9be}
.mcp-overview .mcp-card{min-width:0;background:white;border:1px solid #d9e3ec;border-radius:12px;padding:18px;margin:16px 0}
.mcp-overview .mcp-grid,.mcp-overview .mcp-live{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(145px,100%),1fr))}
.mcp-overview .mcp-live{grid-template-columns:minmax(0,3fr) minmax(0,2fr);margin:16px 0}
.mcp-overview .mcp-live .mcp-card{margin:0}
.mcp-overview h3{margin:0 0 10px;color:#152d47;font-size:1.15em;font-weight:650}
.mcp-overview small,.mcp-overview dt,.mcp-overview .mcp-row span{display:block;font-weight:400;color:#536781;font-size:.9em}
.mcp-overview dd{margin:5px 0 0;font-weight:600}
.mcp-overview .mcp-track{border-top:1px solid #e7eef4;padding:8px 0}
.mcp-overview iframe{display:block;width:100%;border:0;border-radius:8px;margin:10px 0}
.mcp-overview .mcp-video{aspect-ratio:16/9;background:#112339}
.mcp-overview .mcp-audio{height:160px}
.mcp-overview progress{width:100%;margin-top:8px;height:9px;accent-color:#087d77}
@media(max-width:650px){.mcp-overview .mcp-live{grid-template-columns:1fr}}
</style>
{/literal}
<div class="mcp-hero mcp-row">
    <div>
        <div class="mcp-type">{$mcp.type|escape}</div>
        <strong>{$mcp.name|escape}</strong>
        <div class="mcp-state{if $mcp.online} mcp-on{/if}">{$mcp.status|escape}</div>
    </div>
    {if $mcp.panel}<a class="mcp-login" href="{$mcp.panel|escape}" rel="noopener noreferrer" target="_blank">Login to Control Panel</a>{/if}
</div>
<dl class="mcp-card mcp-grid">
    <div><dt>Billing cycle</dt><dd>{$billingcycle|default:'—'|escape}</dd></div>
    <div><dt>Recurring amount</dt><dd>{$recurringamount|default:'—'|escape}</dd></div>
    <div><dt>Next due date</dt><dd>{$nextduedate|default:'—'|escape}</dd></div>
    <div><dt>Payment method</dt><dd>{$paymentmethod|default:'—'|escape}</dd></div>
</dl>
{if !$mcp.available}<p role="status">Live service details are temporarily unavailable. Please try again later.</p>{/if}
