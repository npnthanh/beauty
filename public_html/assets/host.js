document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('submit', function (event) {
        if (event.target.matches('[data-offline-form]')) {
            event.preventDefault();
            event.stopImmediatePropagation();
            alert('Biểu mẫu này chưa kết nối dịch vụ gửi. Vui lòng liên hệ cửa hàng qua thông tin trên trang Liên hệ.');
        }
    }, true);
    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-contact-order]');
        if (!button) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (location.pathname === '/pages/contact-us') {
            alert('Biểu mẫu chưa kết nối dịch vụ gửi. Vui lòng dùng thông tin liên hệ hiển thị trên trang.');
        } else {
            location.href = '/pages/contact-us';
        }
    }, true);
});
