import $ from 'jquery';
import toastr from 'toastr';
import 'toastr/build/toastr.min.css';

window.$ = window.jQuery = $;
window.toastr = toastr;

toastr.options = {
    closeButton: true,
    progressBar: true,
    positionClass: 'toast-top-right',
    timeOut: 4000,
    extendedTimeOut: 1500,
    showMethod: 'fadeIn',
    hideMethod: 'fadeOut',
};

window.showToast = function (message, type = 'success') {
    if (type === 'error') {
        toastr.error(message);
    } else if (type === 'warning') {
        toastr.warning(message);
    } else if (type === 'info') {
        toastr.info(message);
    } else {
        toastr.success(message);
    }
};

