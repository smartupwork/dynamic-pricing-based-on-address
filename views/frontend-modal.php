<div id="electra-pricing-modal" style="display:none;">
    <div class="electra-modal-content">
        <span class="electra-close-btn btn-reset modal__close">&times;</span>
        <h2 class="address-modal-title" >Enter Your Address</h2>
        <form id="electra-address-form">
            
            <div class="form-group">
                <label for="electra-full-address" class="address-full-label" >Full Address:</label>
                <input type="text" id="electra-full-address" class="request-pricing" name="full_address" placeholder="Start typing your full address..." required>
            </div>
            
            <input type="hidden" id="electra-house" name="house">
            <input type="hidden" id="electra-street" name="street">
            <input type="hidden" id="electra-city" name="city">
            <input type="hidden" id="electra-state" name="state">
            <input type="hidden" id="electra-zipcode" name="zipcode">

            <input type="hidden" id="cache-house" name="cache_house">
            <input type="hidden" id="cache-street" name="cache_street">
            <input type="hidden" id="cache-city" name="cache_city">
            <input type="hidden" id="cache-state" name="cache_state">
            <input type="hidden" id="cache-zipcode" name="cache_zipcode">

            <input type="hidden" id="electra-service-slug" value="<?php echo basename(get_permalink()); ?>">
            
            <button type="submit" id="electra-check-price-btn" class="button button-secondary electrascape-btn electrascape-btn--green" style="border:0px;">Check Price</button>
        </form>

        <div id="electra-pricing-results" style="margin-top: 20px;">
            <p id="electra-message"></p>
        </div>
    </div>
</div>

<div id="electra-address-confirm-modal" style="display:none;">
    <div class="electra-modal-content">
        <h3 id="electra-confirm-message" style="margin-bottom: 15px; font-size: 18px;">Confirm Address</h3>
        <p style="font-weight: bold; color: #189E4B; margin-bottom: 20px;" id="electra-confirm-address-text"></p>
        
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button id="btn-keep-address" class="button button-secondary electrascape-btn electrascape-btn--green" style="border:0px;">Keep Address</button>
            <button id="btn-change-address" class="button button-danger electrascape-btn electrascape-btn--red" style="border:0px;">Change</button>
        </div>
    </div>
</div>