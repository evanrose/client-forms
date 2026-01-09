(() => {
    "use strict";

    // Fetch all the forms we want to apply custom Bootstrap validation styles to
    const forms = document.querySelectorAll(".needs-validation");

    // Loop over them and prevent submission
    Array.from(forms).forEach((form) => {
        form.addEventListener(
            "submit",
            (event) => {
                if (!form.checkValidity()) {
                    console.log("invalid");
                    event.preventDefault();
                    event.stopPropagation();
                    window.allowLoginSubmit = false;
                } else {
                    console.log("valid");
                    window.allowLoginSubmit = true;
                }
                form.classList.add("was-validated");
            },
            false
        );
    });
})();

jQuery(document).ready(function ($) {
    $(".client-spinner").removeClass("d-flex").addClass("d-none");

    $("form.client-form").on("submit", function (e) {
        var form = $(this).closest("form");

        // Recaptcha
        if (window.allowLoginSubmit == true && typeof grecaptcha.execute === "function") {
            e.preventDefault();
            grecaptcha
                .execute("XXX", {
                    action: "submit",
                })
                .then(function (token) {
                    window.gtoken = token;
                    client_do_submit(form);
                });
        }

        // Non-recaptcha
        if (window.allowLoginSubmit == true && typeof grecaptcha.execute != "function") {
            e.preventDefault();
            client_do_submit(form);
        }
    });
    $(".bfh-phone").each(function () {
        if ($(this).val() == "(") {
            $(this).val("");
        }
    });
});

function client_do_submit(form) {
    $("#form-submit").attr("disabled", true);
    jQuery(".alert").hide();
    var formData = form.serialize();
    $.ajax({
        dataType: "html",
        contentType: "application/x-www-form-urlencoded",
        url: form_object.ajax_url,
        type: "POST",
        data: formData + "&action=client_submit" + "&client_nonce=" + form_object.client_nonce + "&gtoken=" + window.gtoken,
        success: function (data, textStatus, XMLHttpRequest) {
            var data = JSON.parse(data);
            console.dir("what is data?");
            console.dir(data);
            if (data.success) {
                if (data.redirect) {
                    if (window.location.host === "uat.client.com" && data.redirect.indexOf("https://client.com") == 0) {
                        window.location.assign("https://uat.client.com/" + data.redirect.split(".org/")[1]);
                    } else {
                        if (data && data.redirect && data.redirect.toLowerCase().indexOf("noredirect") < 0) {
                            window.location.assign(data.redirect);
                        } else {
                            window.location.reload();
                        }
                    }
                } else {
                    jQuery(".alert-success").show().html(data.message);
                }
            } else {
                jQuery(".alert-danger").show().html(data.message);
            }
            $(".client-spinner").removeClass("d-flex").addClass("d-none");
        },
        error: function (jqXHR, textStatus, errorThrown) {
            jQuery(".alert-danger").show().html(data.message);
        },
    });
    $(".client-spinner").removeClass("d-none").addClass("d-flex");
    $("#form-submit").attr("disabled", false);
}
