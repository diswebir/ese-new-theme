/**
 * Erfan Sanat (ESE) — Two-Step SMS OTP Authentication Engine.
 * Vanilla JavaScript, zero dependencies, accessible, with RTL & Persian numbers support.
 *
 * @package ErfanSanat\Theme
 */

(function () {
  "use strict";

  var PERSIAN_DIGITS = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹"];

  function toFa(str) {
    return String(str).replace(/\d/g, function (d) {
      return PERSIAN_DIGITS[Number(d)];
    });
  }

  function toEn(str) {
    return String(str).replace(/[۰-۹]/g, function (d) {
      return String(PERSIAN_DIGITS.indexOf(d));
    });
  }

  function formatMobile(phone) {
    var clean = toEn(phone).replace(/\D/g, "");
    if (clean.length === 10 && clean.startsWith("9")) {
      clean = "0" + clean;
    }
    if (clean.length === 11) {
      return toFa(clean.slice(0, 4) + " " + clean.slice(4, 7) + " " + clean.slice(7));
    }
    return toFa(phone);
  }

  document.addEventListener("DOMContentLoaded", function () {
    var config = window.eseSmsData || {};
    var otpDigits = config.otpDigits || 5;

    // DOM Elements
    var stepMobile = document.getElementById("ese-sms-step-mobile");
    var stepOtp = document.getElementById("ese-sms-step-otp");
    var mobileInput = document.getElementById("ese-sms-mobile");
    var btnSend = document.getElementById("ese-sms-btn-send");
    var btnVerify = document.getElementById("ese-sms-btn-verify");
    var btnResend = document.getElementById("ese-sms-btn-resend");
    var btnEditPhone = document.getElementById("ese-sms-btn-edit-phone");
    var timerDisplay = document.getElementById("ese-sms-timer-display");
    var timerCountdown = document.getElementById("ese-sms-timer-countdown");
    var displayMobile = document.getElementById("ese-sms-display-mobile");
    var errorBox = document.getElementById("ese-sms-error");
    var successBox = document.getElementById("ese-sms-success");
    var otpContainer = document.getElementById("ese-otp-inputs-container");
    var fallbackToggle = document.getElementById("ese-auth-fallback-toggle");
    var fallbackContainer = document.getElementById("ese-auth-classic-fallback");
    var smsMainContainer = document.getElementById("ese-sms-auth-main");

    if (!stepMobile || !stepOtp) {
      return;
    }

    var state = {
      mobile: "",
      timerInterval: null,
      cooldown: 0,
      busy: false,
    };

    // 1. Build OTP Digit Input Fields dynamically
    function buildOtpInputs() {
      if (!otpContainer) return;
      otpContainer.innerHTML = "";

      for (var i = 0; i < otpDigits; i++) {
        var input = document.createElement("input");
        input.type = "text";
        input.inputMode = "numeric";
        input.pattern = "[0-9]*";
        input.maxLength = 1;
        input.className = "ese-otp-digit text-center font-black rounded-xl border border-slate-200 bg-slate-50/80 text-slate-900 transition-all focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/15";
        input.dataset.index = String(i);
        input.autocomplete = i === 0 ? "one-time-code" : "off";
        otpContainer.appendChild(input);
      }
    }

    buildOtpInputs();

    // Show inline alert message
    function showError(msg) {
      if (!errorBox) return;
      errorBox.textContent = msg;
      errorBox.classList.remove("hidden");
      if (successBox) successBox.classList.add("hidden");
    }

    function showSuccess(msg) {
      if (!successBox) return;
      successBox.textContent = msg;
      successBox.classList.remove("hidden");
      if (errorBox) errorBox.classList.add("hidden");
    }

    function clearAlerts() {
      if (errorBox) errorBox.classList.add("hidden");
      if (successBox) successBox.classList.add("hidden");
    }

    function setBtnLoading(btn, isLoading, defaultText) {
      if (!btn) return;
      btn.disabled = isLoading;
      var textEl = btn.querySelector(".ese-btn-text");
      var spinnerEl = btn.querySelector(".ese-btn-spinner");

      if (isLoading) {
        if (textEl) textEl.textContent = "لطفاً صبور باشید...";
        if (spinnerEl) spinnerEl.classList.remove("hidden");
        btn.classList.add("opacity-75", "cursor-not-allowed");
      } else {
        if (textEl && defaultText) textEl.textContent = defaultText;
        if (spinnerEl) spinnerEl.classList.add("hidden");
        btn.classList.remove("opacity-75", "cursor-not-allowed");
      }
    }

    // Timer Countdown
    function startCountdown(seconds) {
      clearInterval(state.timerInterval);
      state.cooldown = seconds;

      if (timerDisplay) timerDisplay.classList.remove("hidden");
      if (btnResend) btnResend.classList.add("hidden");

      function updateUI() {
        if (timerCountdown) {
          var m = Math.floor(state.cooldown / 60);
          var s = state.cooldown % 60;
          var text = (m > 0 ? toFa(m) + ":" : "") + (s < 10 && m > 0 ? "۰" : "") + toFa(s);
          timerCountdown.textContent = text;
        }

        if (state.cooldown <= 0) {
          clearInterval(state.timerInterval);
          if (timerDisplay) timerDisplay.classList.add("hidden");
          if (btnResend) btnResend.classList.remove("hidden");
        }
        state.cooldown--;
      }

      updateUI();
      state.timerInterval = setInterval(updateUI, 1000);
    }

    // Step 1: Send OTP
    function handleSendOtp() {
      if (state.busy) return;
      clearAlerts();

      var rawPhone = mobileInput.value.trim();
      var cleanPhone = toEn(rawPhone).replace(/[^0-9]/g, "");

      // Normalize phone number formats:
      // 1. 9368854045 (10 digits starting with 9) -> 09368854045
      // 2. 09368854045 (11 digits starting with 09)
      // 3. 989368854045 (12 digits starting with 989) -> 09368854045
      // 4. 00989368854045 (14 digits starting with 00989) -> 09368854045
      if (cleanPhone.length === 10 && cleanPhone.startsWith("9")) {
        cleanPhone = "0" + cleanPhone;
      } else if (cleanPhone.startsWith("989") && cleanPhone.length === 12) {
        cleanPhone = "0" + cleanPhone.slice(2);
      } else if (cleanPhone.startsWith("00989") && cleanPhone.length === 14) {
        cleanPhone = "0" + cleanPhone.slice(4);
      }

      if (!/^09\d{9}$/.test(cleanPhone)) {
        showError(config.i18n ? config.i18n.invalidMobile : "لطفاً شماره موبایل معتبر (مثال: 09368854045 یا 9368854045) وارد نمایید.");
        mobileInput.focus();
        return;
      }

      state.mobile = cleanPhone;
      state.busy = true;
      setBtnLoading(btnSend, true);

      var formData = new FormData();
      formData.append("action", "ese_sms_send_otp");
      formData.append("_nonce", config.nonce || "");
      formData.append("mobile", cleanPhone);

      fetch(config.ajaxUrl, {
        method: "POST",
        body: formData,
      })
        .then(function (r) {
          return r.json();
        })
        .then(function (res) {
          state.busy = false;
          setBtnLoading(btnSend, false, "دریافت کد تایید");

          if (res && res.success) {
            // Transition to Step 2
            stepMobile.classList.add("hidden");
            stepOtp.classList.remove("hidden");
            if (displayMobile) {
              displayMobile.textContent = formatMobile(cleanPhone);
            }
            showSuccess(res.data.message || "کد تایید با موفقیت ارسال شد.");

            // Focus first OTP field
            var firstDigit = otpContainer.querySelector(".ese-otp-digit");
            if (firstDigit) {
              firstDigit.focus();
              firstDigit.select();
            }

            startCountdown(res.data.cooldown || config.cooldown || 120);
          } else {
            var msg = res && res.data && res.data.message ? res.data.message : "خطا در ارسال پیامک.";
            showError(msg);
            if (res && res.data && res.data.remaining) {
              startCountdown(res.data.remaining);
            }
          }
        })
        .catch(function () {
          state.busy = false;
          setBtnLoading(btnSend, false, "دریافت کد تایید");
          showError(config.i18n ? config.i18n.networkError : "خطای شبکه. لطفاً اتصال اینترنت خود را بررسی فرمایید.");
        });
    }

    if (btnSend) {
      btnSend.addEventListener("click", handleSendOtp);
    }

    if (mobileInput) {
      mobileInput.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
          e.preventDefault();
          handleSendOtp();
        }
      });
    }

    // Step 2: Input navigation & auto-advance
    if (otpContainer) {
      otpContainer.addEventListener("input", function (e) {
        var target = e.target;
        if (!target.classList.contains("ese-otp-digit")) return;

        var val = toEn(target.value).replace(/\D/g, "");
        target.value = val ? val.slice(-1) : "";

        if (target.value) {
          var nextIdx = Number(target.dataset.index) + 1;
          var nextInput = otpContainer.querySelector('[data-index="' + nextIdx + '"]');
          if (nextInput) {
            nextInput.focus();
            nextInput.select();
          } else {
            // Last digit reached: auto verify
            handleVerifyOtp();
          }
        }
      });

      otpContainer.addEventListener("keydown", function (e) {
        var target = e.target;
        if (!target.classList.contains("ese-otp-digit")) return;

        if (e.key === "Backspace" && !target.value) {
          var prevIdx = Number(target.dataset.index) - 1;
          var prevInput = otpContainer.querySelector('[data-index="' + prevIdx + '"]');
          if (prevInput) {
            prevInput.focus();
            prevInput.select();
          }
        } else if (e.key === "ArrowLeft") {
          var next = target.nextElementSibling;
          if (next) next.focus();
        } else if (e.key === "ArrowRight") {
          var prev = target.previousElementSibling;
          if (prev) prev.focus();
        } else if (e.key === "Enter") {
          e.preventDefault();
          handleVerifyOtp();
        }
      });

      // Handle paste of full OTP code
      otpContainer.addEventListener("paste", function (e) {
        var pasted = (e.clipboardData || window.clipboardData).getData("text");
        if (!pasted) return;

        var digits = toEn(pasted).replace(/\D/g, "");
        if (digits.length >= otpDigits) {
          e.preventDefault();
          var inputs = otpContainer.querySelectorAll(".ese-otp-digit");
          inputs.forEach(function (inp, idx) {
            if (digits[idx]) {
              inp.value = digits[idx];
            }
          });
          handleVerifyOtp();
        }
      });
    }

    // Step 2: Verify OTP
    function handleVerifyOtp() {
      if (state.busy) return;
      clearAlerts();

      var inputs = otpContainer.querySelectorAll(".ese-otp-digit");
      var code = "";
      inputs.forEach(function (inp) {
        code += toEn(inp.value.trim());
      });

      if (code.length < otpDigits) {
        showError("لطفاً تمام " + toFa(otpDigits) + " رقم کد تایید را وارد نمایید.");
        return;
      }

      state.busy = true;
      setBtnLoading(btnVerify, true);

      var formData = new FormData();
      formData.append("action", "ese_sms_verify_otp");
      formData.append("_nonce", config.nonce || "");
      formData.append("mobile", state.mobile);
      formData.append("otp_code", code);

      try {
        var urlParams = new URLSearchParams(window.location.search);
        var redirectParam = urlParams.get("redirect_to");
        if (redirectParam) {
          formData.append("redirect_to", redirectParam);
        } else if (window.location.pathname && !window.location.pathname.includes("my-account")) {
          formData.append("redirect_to", window.location.href);
        }
      } catch (err) {}

      fetch(config.ajaxUrl, {
        method: "POST",
        body: formData,
      })
        .then(function (r) {
          return r.json();
        })
        .then(function (res) {
          state.busy = false;
          setBtnLoading(btnVerify, false, "ورود به حساب کاربری");

          if (res && res.success) {
            showSuccess(res.data.message || "ورود موفقیت‌آمیز بود. در حال انتقال...");
            setTimeout(function () {
              window.location.href = res.data.redirect || "/my-account/";
            }, 600);
          } else {
            var msg = res && res.data && res.data.message ? res.data.message : "کد تایید اشتباه است.";
            showError(msg);

            // Shake & clear OTP fields
            inputs.forEach(function (inp) {
              inp.value = "";
              inp.classList.add("border-rose-400", "bg-rose-50/50");
              setTimeout(function () {
                inp.classList.remove("border-rose-400", "bg-rose-50/50");
              }, 1200);
            });
            var firstDigit = otpContainer.querySelector(".ese-otp-digit");
            if (firstDigit) firstDigit.focus();
          }
        })
        .catch(function () {
          state.busy = false;
          setBtnLoading(btnVerify, false, "ورود به حساب کاربری");
          showError(config.i18n ? config.i18n.networkError : "خطای ارتباط با سرور.");
        });
    }

    if (btnVerify) {
      btnVerify.addEventListener("click", handleVerifyOtp);
    }

    // Step 2: Resend button
    if (btnResend) {
      btnResend.addEventListener("click", function () {
        if (state.cooldown > 0) return;
        handleSendOtp();
      });
    }

    // Step 2: Edit phone button (Back to Step 1)
    if (btnEditPhone) {
      btnEditPhone.addEventListener("click", function () {
        clearAlerts();
        stepOtp.classList.add("hidden");
        stepMobile.classList.remove("hidden");
        mobileInput.focus();
        mobileInput.select();
      });
    }

    // Fallback switch: toggle between SMS Auth and classic username/password
    if (fallbackToggle && fallbackContainer && smsMainContainer) {
      fallbackToggle.addEventListener("click", function (e) {
        e.preventDefault();
        var isClassicVisible = !fallbackContainer.classList.contains("hidden");

        if (isClassicVisible) {
          fallbackContainer.classList.add("hidden");
          smsMainContainer.classList.remove("hidden");
          fallbackToggle.innerHTML = "ورود با نام کاربری و کلمه عبور سنتی &larr;";
        } else {
          fallbackContainer.classList.remove("hidden");
          smsMainContainer.classList.add("hidden");
          fallbackToggle.innerHTML = "بازگشت به ورود سریع با پیامک (OTP) &rarr;";
        }
      });
    }
  });
})();
