// Lindungi halaman yang membutuhkan sesi login.
(function () {
    fetch('/api/auth/status', {headers: {'Accept': 'application/json'}})
        .then(function (response) { return response.json(); })
        .then(function (data) {
            if (!data.authenticated) {
                window.location.replace('/login');
            }
        })
        .catch(function () {
            window.location.replace('/login');
        });
})();
