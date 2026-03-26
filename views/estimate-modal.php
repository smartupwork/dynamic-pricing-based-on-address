<?php

/**
 * View file for the Estimate Request Form Modal.
 * Used as a fallback when instant pricing is not found.
 */
?>

<div id="electra-estimate-modal" class="modal-overlay" style="display:none;">

    <div class="modal-content estimate-content">
        <div class="form-logo">
            <img src="<?php echo site_url(); ?>/wp-content/uploads/2025/06/electrascape-logo.svg" alt="LOGO" loading="lazy">
        </div>
        <span class="estimate-close-btn btn-reset modal__close">&times;</span>

        <header>
            <div class="headerheading">
                <h1>Estimate Request Form</h1>
            </div>
            <p id="estimate-dynamic-message" style="font-size:17px; font-weight: 400; margin-bottom: 15px;"></p>
        </header>

        <form id="electra-estimate-form">

            <input type="hidden" id="estimate-house" name="house">
            <input type="hidden" id="estimate-street" name="street">
            <input type="hidden" id="estimate-city" name="city">
            <input type="hidden" id="estimate-state" name="state">
            <input type="hidden" id="estimate-zipcode" name="zipcode">
            <input type="hidden" id="estimate-service-slug" name="service_slug">

            <div class="form-row">
                <div class="firstname">
                    <label for="estimate-first-name">First name</label>
                    <input type="text" id="estimate-first-name" name="first_name" required>
                </div>
                <div class="lastname">
                    <label for="estimate-last-name">Last name</label>
                    <input type="text" id="estimate-last-name" name="last_name" required>
                </div>
                <div class="email">
                    <label for="estimate-email">Email</label>
                    <input type="text" id="estimate-email" name="email" required>
                </div>
            </div>

            <fieldset class="project-details">
                <legend>Project</legend>
                <div class="address-display">
                    <div class="firstplace">
                        <div class="house">
                            <label for="estimate-house-display">House</label>
                            <input type="text" id="estimate-house-display">
                        </div>
                        <div class="street">
                            <label for="estimate-street-display">Street</label>
                            <input type="text" id="estimate-street-display">
                        </div>
                    </div>

                    <div class="secondplace">
                        <div class="city">
                            <label for="estimate-city-display">City</label>
                            <input type="text" id="estimate-city-display">
                        </div>
                        <div class="state">
                            <label for="estimate-state-display">State</label>
                            <input type="text" id="estimate-state-display">
                        </div>
                        <div class="zip">
                            <label for="estimate-zip-display">Zip</label>
                            <input type="text" id="estimate-zip-display">
                        </div>
                    </div>
                </div>
            </fieldset>

            <fieldset class="service-details">
                <legend>Service</legend>
                <div class="checkbox-group">
                    <div class="checkboxfirstrow">
                        <div class="checkbox-item"><input type="checkbox" id="service-lawn-cut" name="services[]" value="lawn-cut"><label for="service-lawn-cut">lawn cut & trim</label></div>
                        <div class="checkbox-item"><input type="checkbox" id="service-fertilizer" name="services[]" value="fertilizer"><label for="service-fertilizer">fertilizer</label></div>
                        <div class="checkbox-item"><input type="checkbox" id="service-bush-removal" name="services[]" value="bush-removal"><label for="service-bush-removal">bush removal</label>
                        </div>
                    </div>
                    <div class="checkboxfirstrow">
                        <div class="checkbox-item"><input type="checkbox" id="service-lawn-dethatch" name="services[]" value="lawn-dethatch"><label for="service-lawn-dethatch">lawn dethatch</label></div>
                        <div class="checkbox-item"><input type="checkbox" id="service-seed" name="services[]" value="seed"><label for="service-seed">seed</label></div>
                        <div class="checkbox-item"><input type="checkbox" id="service-spring-clean" name="services[]" value="spring-clean"><label for="service-spring-clean">spring clean uo</label>
                        </div>
                    </div>
                    <div class="checkboxfirstrow">
                        <div class="checkbox-item"><input type="checkbox" id="service-lawn-aeration" name="services[]" value="lawn-aeration"><label for="service-lawn-aeration">lawn aeration</label></div>
                        <div class="checkbox-item"><input type="checkbox" id="service-bush-trim" name="services[]" value="bush-trim"><label for="service-bush-trim">bush trim</label></div>
                        <div class="checkbox-item"><input type="checkbox" id="service-topping-install" name="services[]" value="topping-install"><label for="service-topping-install">topping install</label>
                        </div>
                    </div>
                </div>
            </fieldset>

            <fieldset class="notes-details">
                <legend>Notes:</legend>
                <textarea id="estimate-notes" name="notes" rows="3"></textarea>
            </fieldset>
            <div class="submitbtn">
                <button type="submit" id="electra-send-estimate-btn" class="submit">Submit</button>
            </div>

            <p class="form-footer">An Electrascape professional will contact you via email shortly.</p>
        </form>
    </div>
</div>

<div id="electra-thank-you-modal" class="modal-overlay modal-thank-you" style="display:none;">
    <div class="modal-content thank-you-content">
        <h3 class="success-message">Request Sent!</h3>
        <p>Thank you for your submission. The team will contact you shortly.</p>
    </div>
</div>