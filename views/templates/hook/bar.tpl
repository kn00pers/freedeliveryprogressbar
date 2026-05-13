<div id="probar-free-shipping-container"
     data-threshold="{$threshold|floatval}"
     style="--probar-color: {$color|escape:'html':'UTF-8'};">
    <div class="probar-free-shipping-wrapper {if $percentage >= 100}complete{/if}">
        <p class="probar-shipping-text">
            {if $percentage >= 100}
                {$text_achieved|escape:'html':'UTF-8'}
            {else}
                {$text_missing|escape:'html':'UTF-8'}
            {/if}
        </p>
        <div class="probar-progress-bar-container">
            <div class="probar-progress-bar-fill" style="width: {$percentage|floatval}%"></div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof prestashop !== 'undefined') {
            prestashop.on('updatedCart', function () {
                location.reload();
            });
        }
    });
</script>