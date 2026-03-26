// Global scope declarations
let autocomplete;
let isMapInitialized = false;
let geocoder;
let isGeocoderInitialized = false;
let isGeocodeSuccess = false;

// --- CRITICAL GLOBAL COOKIE CONSTANTS ---
const ADDRESS_COOKIE_NAME = "electra_cached_address";
const RESULTS_COOKIE_NAME = "electra_cached_results";

/* --- UTILITY FUNCTIONS --- */
function setCookie(name, value, days) {
  let expires = "";
  if (days) {
    const date = new Date();
    date.setTime(date.getTime() + days * 24 * 60 * 60 * 1000);
    expires = "; expires=" + date.toUTCString();
  }
  document.cookie =
    name + "=" + (value || "") + expires + "; path=/; SameSite=Lax";
}

function getCookie(name) {
  const nameEQ = name + "=";
  const ca = document.cookie.split(";");
  for (let i = 0; i < ca.length; i++) {
    let c = ca[i];
    while (c.charAt(0) === " ") c = c.substring(1, c.length);
    if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
  }
  return null;
}

function clearPricingCookies() {
  setCookie(ADDRESS_COOKIE_NAME, "", -1);
  setCookie(RESULTS_COOKIE_NAME, "", -1);
}

function updateFormAndCache(houseNumber, route, city, state, zipcode) {
  // These are the IDs your AJAX looks for
  jQuery("#electra-house").val(houseNumber);
  jQuery("#electra-street").val(route);
  jQuery("#electra-city").val(city);
  jQuery("#electra-state").val(state);
  jQuery("#electra-zipcode").val(zipcode);

  // Sync with cache fields if used
  jQuery("#cache-house").val(houseNumber);

  const addressData = JSON.stringify({
    house: houseNumber,
    street: route,
    city: city,
    state: state,
    zipcode: zipcode,
  });
  setCookie(ADDRESS_COOKIE_NAME, addressData, 30);
}

/* --- GOOGLE MAPS & AUTOCOMPLETE --- */
function attachAutocomplete() {
  const searchInput = document.getElementById("address-search");

  if (!searchInput || isMapInitialized) return;

  if (
    typeof google === "undefined" ||
    typeof google.maps === "undefined" ||
    typeof google.maps.places === "undefined"
  ) {
    console.log("Waiting for Google Maps API to load...");
    return;
  }

  isMapInitialized = true;

  const options = {
    types: ["address"], // can also try ["geocode"] if you want broader results
    componentRestrictions: { country: "us" },
    fields: ["address_components", "geometry", "formatted_address", "place_id"],
  };

  autocomplete = new google.maps.places.Autocomplete(searchInput, options);

  autocomplete.addListener("place_changed", function () {
    const place = autocomplete.getPlace();

    if (!place.geometry) {
      console.warn(
        "No geometry found for this place. User may need to refine input.",
      );
      return;
    }

    fillInAddressSafely(place);
  });

  console.log("Autocomplete attached successfully.");
}

window.initMap = function () {
  if (typeof google.maps.Geocoder !== "undefined" && !isGeocoderInitialized) {
    geocoder = new google.maps.Geocoder();
    isGeocoderInitialized = true;
  }
  attachAutocomplete();
};

const observer = new MutationObserver((mutations) => {
  if (document.getElementById("address-search") && !isMapInitialized) {
    attachAutocomplete();
  }
});
observer.observe(document.body, { childList: true, subtree: true });

function fillInAddressSafely(place) {
  if (!place || !place.address_components) return;

  let houseNumber = "",
    route = "",
    city = "",
    state = "",
    zipcode = "";

  // ✅ Loop through every component to find the specific street_number
  for (const component of place.address_components) {
    const types = component.types;

    if (types.includes("street_number") || types.includes("premise")) {
      houseNumber = component.long_name;
      jQuery("#electra-house").val(houseNumber);
      jQuery("input[name='house']").val(houseNumber);
    } else if (types.includes("route")) {
      route = component.long_name;
    } else if (types.includes("locality")) {
      city = component.long_name;
    } else if (types.includes("administrative_area_level_1")) {
      state = component.short_name;
    } else if (types.includes("postal_code")) {
      zipcode = component.long_name;
    }
  }

  // ✅ FORCED SYNC: Update the hidden inputs IMMEDIATELY
  jQuery("#electra-house").val(houseNumber);
  jQuery("#electra-street").val(route);
  jQuery("#electra-city").val(city);
  jQuery("#electra-state").val(state);
  jQuery("#electra-zipcode").val(zipcode);

  console.log("📍 House number locked into hidden input:", houseNumber);

  // If houseNumber is still missing after search, attempt geocoder fallback
  if (!houseNumber && place.formatted_address) {
    console.log("House missing in components, parsing formatted_address...");
    const firstPart = place.formatted_address.split(" ")[0];
    if (!isNaN(firstPart)) {
      houseNumber = firstPart;
      jQuery("#electra-house").val(houseNumber);
    }
  }

  updateFormAndCache(houseNumber, route, city, state, zipcode);
  jQuery("#electra-address-form").trigger("submit");
}

function forceParseGeocoderResult(result) {
  if (!result.address_components) return;
  let houseNumber = "",
    route = "",
    city = "",
    state = "",
    zipcode = "";

  for (const component of result.address_components) {
    const type = component.types[0];
    switch (type) {
      case "street_number":
      case "premise":
        houseNumber = component.long_name;
        break;
      case "route":
        route = component.long_name;
        break;
      case "locality":
      case "administrative_area_level_2":
      case "postal_town":
        if (!city) city = component.long_name;
        break;
      case "administrative_area_level_1":
        state = component.short_name;
        break;
      case "postal_code":
        zipcode = component.long_name;
        break;
    }
  }
  updateFormAndCache(houseNumber, route, city, state, zipcode);
}

/* --- PRICING RENDERER --- */

function displayPricing(data) {
  console.log(data);
  // --- 1. SET COOKIES (Keep your existing logic here) ---
  const currentAddr = {
    house: jQuery("#electra-house").val() || jQuery("#cache-house").val() || "",
    street:
      jQuery("#electra-street").val() || jQuery("#cache-street").val() || "",
    city: jQuery("#electra-city").val() || jQuery("#cache-city").val() || "",
    state: jQuery("#electra-state").val() || jQuery("#cache-state").val() || "",
    zipcode:
      jQuery("#electra-zipcode").val() || jQuery("#cache-zipcode").val() || "",
    full_address: data.address,
    priceFound: true,
  };

  if (currentAddr.city)
    setCookie(ADDRESS_COOKIE_NAME, JSON.stringify(currentAddr), 30);
  setCookie(RESULTS_COOKIE_NAME, JSON.stringify(data), 1);

  const pricingSection = jQuery("#pricing");
  const fullAddress = data.address;

  // --- 2. UPDATE ONE-TIME CARDS ---
  const oneTimePrices = {
    [data.current_service.name]: data.current_service.price,
    ...data.extra_prices,
  };
  Object.entries(oneTimePrices).forEach(([columnName, priceValue]) => {
    if (priceValue) {
      const $btn = pricingSection.find(
        `.pricing-card__button[data-service="${columnName}"]`,
      );
      if ($btn.length) {
        const $card = $btn.closest(".pricing-card");
        const $form = $btn.closest("form");
        const formattedPrice = parseFloat(priceValue).toFixed(2);

        // Inject address into hidden select
        $form
          .find(".js-address-select")
          .html(
            `<option value="${fullAddress}" selected>${fullAddress}</option>`,
          );

        $card.find(".js-dynamic-price").text(`Starting at $${formattedPrice}`);
        $btn
          .attr("data-price", formattedPrice)
          .attr("data-address", fullAddress);
        $btn.prop("disabled", false).css({ opacity: "1", cursor: "pointer" });
        $btn.find(".btn-text").text("Add to Cart");
      }
    }
  });

  // --- 3. UPDATE SUBSCRIPTION CARDS ---
 const $subCards = pricingSection.find("#subscription .pricing-card");
$subCards.each(function () {
    const $card = jQuery(this);
    const $btn = $card.find(".pricing-card__button");
    const $form = $btn.closest("form");
    const serviceTag = $btn.attr("data-service");
    
    let currentPrice = 0;
    if (serviceTag === "basic") currentPrice = data.plans.basic;
    else if (serviceTag === "beefy") currentPrice = data.plans.beefy;
    else if (serviceTag === "deluxe") currentPrice = data.plans.deluxe;

    if (currentPrice) {
      const formattedPrice = parseFloat(currentPrice).toFixed(2);

      // 1. Inject address AND trigger change event
      const $select = $form.find(".js-address-select");
      $select.html(`<option value="${fullAddress}" selected>${fullAddress}</option>`);
      $select.trigger('change'); // <--- This tells the theme script the value exists

      // 2. Update UI
      $card.find(".pricing-card__price strong").first().text(`$${formattedPrice}/month`);

      // 3. Populate Button Attributes
      $btn.attr("data-price", formattedPrice);
      $btn.attr("data-address", fullAddress); 
      
      // 4. Unlock
      $btn.prop("disabled", false).css({ "opacity": "1", "cursor": "pointer" });
      $btn.find(".btn-text").text("Add to Cart");
    }
});
  pricingSection.fadeIn(400);
  jQuery("html, body")
    .stop()
    .animate({ scrollTop: pricingSection.offset().top - 120 }, 800);
}

function startSearchLoading() {
  // Find the button globally to ensure it works in both Hero and Results areas
  const $btn = jQuery("#main-search-btn");

  if ($btn.length) {
    $btn.prop("disabled", true).addClass("is-loading");
    $btn.find("svg").hide();

    $btn.find(".btn-spinner").remove();

    $btn.append('<div class="btn-spinner"></div>');
    console.log("Spinner injected into button");
  }
}

function stopSearchLoading() {
  const $btn = jQuery("#main-search-btn");
  if ($btn.length) {
    $btn.prop("disabled", false).removeClass("is-loading");
    $btn.find(".btn-spinner").remove();
    $btn.find("svg").show();
  }
}

/* --- MAIN EXECUTION --- */
jQuery(document).ready(function ($) {
  if (typeof google !== "undefined" && google.maps && google.maps.places) {
    window.initMap();
  }

  const getAddressCookie = getCookie(ADDRESS_COOKIE_NAME);
  let cachedData = null;

  if (getAddressCookie) {
    try {
      cachedData = JSON.parse(decodeURIComponent(getAddressCookie));
    } catch (e) {
      console.error("Error parsing address cookie", e);
    }
  }

  let addressToUse = null;

  if (typeof electraUserData !== "undefined" && electraUserData.full_address) {
    addressToUse = electraUserData;
  } else if (cachedData) {
    addressToUse = cachedData;
  }

  if (addressToUse && (addressToUse.full_address || addressToUse.house)) {
    const searchInput = jQuery("#address-search");

    if (
      searchInput.length &&
      !searchInput.val() &&
      !searchInput.data("is-autofilled")
    ) {
      const displayString =
        addressToUse.full_address ||
        `${addressToUse.house} ${addressToUse.street || ""}, ${addressToUse.city} ${addressToUse.state} ${addressToUse.zipcode}`;

      searchInput.val(displayString.replace(/\s+/g, " ").trim());

      jQuery("#electra-house").val(addressToUse.house || "");
      jQuery("#electra-street").val(addressToUse.street || "");
      jQuery("#electra-city").val(addressToUse.city || "");
      jQuery("#electra-state").val(addressToUse.state || "");
      jQuery("#electra-zipcode").val(addressToUse.zipcode || "");

      // 3. Mark as filled and trigger
      searchInput.data("is-autofilled", true);

      // 4. Submit the form so the pricing or "Request Estimate" button appears
      setTimeout(() => {
        jQuery("#electra-address-form").trigger("submit");
      }, 500);
    }
  }

  const currentServiceSlug = $("#electra-service-slug").val();
  const estimateModal = $("#electra-estimate-modal");
  const thankYouModal = $("#electra-thank-you-modal");

  let isGeocoding = false;
  $(document).on("submit", "#electra-address-form", function (e) {
    e.preventDefault();

    const $form = $(this);
    const searchBtn = $("#main-search-btn");
    const addressText = $("#address-search").val().trim();

    const houseVal = document.getElementById("electra-house").value;
    const streetVal = document.getElementById("electra-street").value;

    if (!addressText) return;

    executePricingAjax();

    function executePricingAjax() {
      startSearchLoading();

      const ajaxData = {
        action: "electra_lookup_pricing",
        security: electraPricing.nonce,
        house: houseVal,
        street: streetVal,
        city: jQuery("#electra-city").val(),
        state: jQuery("#electra-state").val(),
        zipcode: jQuery("#electra-zipcode").val(),
        service_slug: currentServiceSlug,
      };
      console.log(
        "HOUSE INPUT ELEMENT:",
        document.getElementById("electra-house"),
      );
      console.log(
        "HOUSE VALUE AT SEND:",
        document.getElementById("electra-house").value,
      );
      console.log("🚀 SENDING TO AJAX:", ajaxData);

      $.ajax({
        url: electraPricing.ajaxurl,
        type: "POST",
        data: ajaxData,
        success: function (response) {
          searchBtn.prop("disabled", false).removeClass("is-loading");
          searchBtn.find(".btn-spinner").hide();
          searchBtn.find("svg").show();

          if (response.success && response.data.status === "found") {
            displayPricing(response.data);
            $("#request-estimate-form-popup").hide();
          } else {
            console.log("pricing not found");

            const currentAddr = {
              house: $("#electra-house").val(),
              street: $("#electra-street").val(),
              city: $("#electra-city").val(),
              state: $("#electra-state").val(),
              zipcode: $("#electra-zipcode").val(),
              full_address: $("#address-search").val(),
              priceFound: false, // <--- Mark as failed
            };
            setCookie(ADDRESS_COOKIE_NAME, JSON.stringify(currentAddr), 30);

            const reason = response.data.reason;
            let displayMessage = "";

            if (reason === "area_not_established") {
              displayMessage =
                "We're sorry but we aren't yet established in your area. We are growing quickly however and ask that you fill out the following form. We will contact you as soon as we are on your block. Until then please consider becoming an Electrascape member today.";
            } else if (reason === "blank_field") {
              displayMessage =
                "This service requires a site visit to be priced accurately. Please fill out the following form and we will contact you to arrange a visit. Until then you can take advantage of becoming an Electrascape subscription service member. These are priced and can be purchased immediately directly from our site.";
            }

            $("#request-estimate-form-popup a").data(
              "dynamic-msg",
              displayMessage,
            );

            $("#request-estimate-form-popup").fadeIn();
            // $("#pricing").slideUp();
          }
        },
        error: function () {
          stopSearchLoading();
          alert("Network error.");
        },
      });
    }
  });

  function validateModalAddress() {
    const $modal = $("#lawn-care-single");
    const $addressSelect = $modal.find(".js-address-select");
    const $addToCartBtn = $modal.find(".js-add-to-cart-popup");
    const selectedValue = $addressSelect.val();

    // Disable if value is empty, null, or the "+ Add new address" trigger
    if (!selectedValue || selectedValue === "" || selectedValue === "__new") {
      $addToCartBtn
        .prop("disabled", true)
        .css("opacity", "0.5")
        .css("cursor", "not-allowed");
    } else {
      $addToCartBtn
        .prop("disabled", false)
        .css("opacity", "1")
        .css("cursor", "pointer");
    }
  }

  $(document).on("click", '[data-modal="lawn-care-single"]', function () {
    // Small timeout to ensure the modal is in the DOM/visible before checking
    setTimeout(validateModalAddress, 100);
  });

  $(document).on("change", ".js-address-select", function () {
    const selectedValue = $(this).val();

    if (selectedValue === "__new") {
      const $modal = $("#lawn-care-single");
      const $closeBtn = $modal.find("[data-close-modal], .modal__close");

      // Close modal properly via theme logic
      if ($closeBtn.length) {
        $closeBtn.trigger("click");
      } else {
        $modal.fadeOut(300);
        $("body, html").removeClass("modal-open is-active no-scroll");
      }

      // Unlock scroll and scroll to search
      document.body.style.setProperty("overflow", "auto", "important");
      const $searchSection = $("#address-search").closest("section");
      if ($searchSection.length) {
        $("html, body").animate(
          { scrollTop: $searchSection.offset().top - 100 },
          800,
        );
      }

      // Reset the dropdown state
      $(this).val($(this).find("option:first").val());
    }

    // Run validation after any change
    validateModalAddress();
  });

  $(document).on("click", "#request-estimate-form-popup a", function (e) {
    e.preventDefault();

    const $btn = $(this);
    const displayMessage = $btn.data("dynamic-msg");

    // 1. Set the dynamic message in the modal
    $("#estimate-dynamic-message").text(displayMessage);

    // 2. Grab address values from the hidden fields (filled by Google/Autofill)
    const houseVal = $("#electra-house").val() || "";
    const streetVal = $("#electra-street").val() || "";
    const cityVal = $("#electra-city").val() || "";
    const stateVal = $("#electra-state").val() || "";
    const zipVal = $("#electra-zipcode").val() || "";
    const serviceSlugVal = $("#electra-service-slug").val();

    // 3. Populate Hidden fields of the Estimate Form
    $("#estimate-house").val(houseVal);
    $("#estimate-street").val(streetVal);
    $("#estimate-city").val(cityVal);
    $("#estimate-state").val(stateVal);
    $("#estimate-zipcode").val(zipVal);
    $("#estimate-service-slug").val(serviceSlugVal);

    // 4. Populate Visible display fields of the Estimate Form
    $("#estimate-house-display").val(houseVal);
    $("#estimate-street-display").val(streetVal);
    $("#estimate-city-display").val(cityVal);
    $("#estimate-state-display").val(stateVal);
    $("#estimate-zip-display").val(zipVal);

    // 5. Open the Modal
    $("#electra-estimate-modal").fadeIn().css("display", "flex");
  });

  $(document).on("submit", "#electra-estimate-form", function (e) {
    e.preventDefault();
    const $form = $(this);
    const submitButton = $("#electra-send-estimate-btn");
    const originalText = submitButton.text();

    submitButton.prop("disabled", true).text("Sending...");

    const formData = $form.serializeArray();
    formData.push({ name: "security", value: electraPricing.nonce });
    formData.push({ name: "action", value: "electra_send_estimate" });

    $.ajax({
      url: electraPricing.ajaxurl,
      type: "POST",
      data: formData,
      success: function (response) {
        submitButton.prop("disabled", false).text(originalText);
        if (response.success) {
          estimateModal.hide();
          $("#request-estimate-form-popup").hide();
          thankYouModal.css("display", "flex");
          setTimeout(() => thankYouModal.hide(), 5000);
        } else {
          estimateModal.hide();
          $("#request-estimate-form-popup").hide();
          alert(response.data.message || "Something went wrong.");
        }
      },
    });
  });

  $(document).on("click", "#btn-reset-address", function (e) {
    e.preventDefault();

    const addressSearchBar = $(".search-wrapper");
    const addressDisplayArea = $("#address-display-area");
    const searchInput = $("#address-search");

    addressDisplayArea.fadeOut(200, function () {
      addressSearchBar.css("display", "flex").show();

      // Safely move it into the area
      addressSearchBar.detach().appendTo(addressDisplayArea);

      addressDisplayArea.fadeIn(200);

      isMapInitialized = false;
      searchInput.val("").focus();

      if (typeof google !== "undefined") {
        attachAutocomplete();
      }
    });
  });

  $(document).on("click", ".electra-add-to-cart-btn", function (e) {
    e.preventDefault();

    const $btn = $(this);
    const serviceName = $btn.data("service");
    const servicePrice = $btn.data("price");
    const serviceAddress = $btn.data("address");
    const productId = 1055;

    $btn.text("Adding...").prop("disabled", true);

    $.ajax({
      url: electraPricing.ajaxurl,
      type: "POST",
      data: {
        action: "woocommerce_add_to_cart",
        product_id: productId,
        quantity: 1,
        dynamic_price: servicePrice,
        service_name: serviceName,
        service_address: serviceAddress,
      },
      success: function (response) {
        console.log("AJAX Success Response:", response);
        if (
          typeof wc_add_to_cart_params !== "undefined" &&
          wc_add_to_cart_params.checkout_url
        ) {
          window.location.href = wc_add_to_cart_params.checkout_url;
        } else {
          window.location.href = window.location.origin + "/checkout/";
        }
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Selection failed. Please try again.");
        $btn.text("Buy Now").prop("disabled", false);
      },
    });
  });

  $(".estimate-close-btn").on("click", () => estimateModal.hide());
  $(window).on("click", (e) => {
    if ($(e.target).is(estimateModal)) estimateModal.hide();
  });
});
