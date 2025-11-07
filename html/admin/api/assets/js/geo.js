/* global navigator, window, document */
(function () {
  'use strict';

  var DEFAULT_INTERVAL = 5 * 60 * 1000; // 5 minutes

  function ajax(method, url, payload) {
    return new Promise(function (resolve, reject) {
      var xhr = new XMLHttpRequest();
      xhr.open(method, url, true);
      xhr.setRequestHeader('Content-Type', 'application/json;charset=utf-8');
      xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
          if (xhr.status >= 200 && xhr.status < 300) {
            try {
              resolve(JSON.parse(xhr.responseText));
            } catch (e) {
              resolve({});
            }
          } else {
            reject(new Error('HTTP ' + xhr.status));
          }
        }
      };
      xhr.onerror = function () { reject(new Error('Network error')); };
      xhr.send(payload ? JSON.stringify(payload) : null);
    });
  }

  function notify(message, type) {
    type = type || 'danger';
    if (window.toastr) {
      window.toastr[type](message);
    } else {
      window.alert(message);
    }
  }

  function getPosition(options) {
    return new Promise(function (resolve, reject) {
      if (!navigator.geolocation) {
        reject(new Error('Trình duyệt không hỗ trợ định vị.'));
        return;
      }
      navigator.geolocation.getCurrentPosition(function (position) {
        resolve(position.coords);
      }, function (error) {
        switch (error.code) {
          case error.PERMISSION_DENIED:
            reject(new Error('Bạn đã từ chối quyền truy cập vị trí.'));
            break;
          case error.POSITION_UNAVAILABLE:
            reject(new Error('Không thể xác định vị trí hiện tại.'));
            break;
          case error.TIMEOUT:
            reject(new Error('Yêu cầu vị trí quá thời gian cho phép.'));
            break;
          default:
            reject(new Error('Không lấy được vị trí.'));
        }
      }, options || { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
    });
  }

  function GeoTracker(config) {
    this.accountId = config.accountId;
    this.jobId = config.jobId || null;
    this.interval = config.interval || DEFAULT_INTERVAL;
    this.isActive = false;
    this.timer = null;
    this.endpoints = config.endpoints;
  }

  GeoTracker.prototype.start = function () {
    if (this.isActive) {
      return;
    }
    this.isActive = true;
    this._captureAndSend();
    this.timer = window.setInterval(this._captureAndSend.bind(this), this.interval);
  };

  GeoTracker.prototype.stop = function () {
    this.isActive = false;
    if (this.timer) {
      window.clearInterval(this.timer);
      this.timer = null;
    }
  };

  GeoTracker.prototype._captureAndSend = function () {
    var self = this;
    getPosition().then(function (coords) {
      return ajax('POST', self.endpoints.track, {
        id_acc: self.accountId,
        cv_id: self.jobId,
        lat: coords.latitude,
        lng: coords.longitude,
        status: 'on'
      });
    }).catch(function (error) {
      self.stop();
      notify(error.message, 'error');
      ajax('POST', self.endpoints.status, {
        id_acc: self.accountId,
        status: 'off'
      }).catch(function () {
        // ignore
      });
    });
  };

  function handleAction(button, endpoint, tracker, options) {
    var loadingLabel = button.getAttribute('data-loading') || 'Đang xử lý...';
    var originalHtml = button.innerHTML;
    button.disabled = true;
    button.innerHTML = loadingLabel;

    return getPosition().then(function (coords) {
      var payload = Object.assign({
        lat: coords.latitude,
        lng: coords.longitude,
        id_acc: options.accountId,
        id_cv: options.jobId
      }, options.extra || {});

      return ajax('POST', endpoint, payload).then(function (response) {
        if (response && response.success && tracker) {
          if (options.action === 'receive') {
            tracker.jobId = options.jobId;
            tracker.start();
          } else if (options.action === 'complete') {
            tracker.stop();
          }
        }
        return response;
      });
    }).catch(function (error) {
      notify(error.message, 'error');
      throw error;
    }).finally(function () {
      button.disabled = false;
      button.innerHTML = originalHtml;
    });
  }

  window.GeoModule = {
    createTracker: function (config) {
      return new GeoTracker(config);
    },
    handleAction: handleAction,
    ajax: ajax,
    notify: notify,
    getPosition: getPosition
  };
})();
