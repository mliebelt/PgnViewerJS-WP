window.initPGNV = function (mode, id, config) {
  function callPGNV() {
    if (typeof PGNV !== "undefined" && typeof PGNV[mode] === "function") {
      try {
        PGNV[mode](id, config);
      } catch (error) {
        console.error("Error calling PGNV." + mode + ":", error);
      }
    } else {
      console.error("PGNV or PGNV." + mode + " is not a function");
    }
  }

  if (typeof PGNV !== "undefined") {
    callPGNV();
  } else {
    let timeout = setTimeout(() => {
      console.error("Timeout waiting for PGNV to load");
    }, 5000); // 5 second timeout

    document.addEventListener(
      "pgnvReady",
      function () {
        clearTimeout(timeout);
        callPGNV();
      },
      { once: true },
    );
  }
};

(function () {
  var pgnvReadyEvent = new Event("pgnvReady");

  function checkPGNVLoaded() {
    if (typeof PGNV !== "undefined") {
      document.dispatchEvent(pgnvReadyEvent);
    } else {
      setTimeout(checkPGNVLoaded, 100);
    }
  }

  checkPGNVLoaded();
})();
