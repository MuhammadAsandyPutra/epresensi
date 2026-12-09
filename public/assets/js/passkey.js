/* Biometrik (WebAuthn / passkey): masuk dan mendaftar dengan Face ID, sidik jari, atau Windows Hello. */
(function (w) {
    'use strict';

    function keBuffer(b64u) {
        var s = b64u.replace(/-/g, '+').replace(/_/g, '/');
        while (s.length % 4) { s += '='; }
        var biner = atob(s), u = new Uint8Array(biner.length);
        for (var i = 0; i < biner.length; i++) { u[i] = biner.charCodeAt(i); }
        return u.buffer;
    }

    function keB64u(buffer) {
        var u = new Uint8Array(buffer), s = '';
        for (var i = 0; i < u.length; i++) { s += String.fromCharCode(u[i]); }
        return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    async function kirim(url, isi, token) {
        var res = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(isi || {})
        });
        var json = {};
        try { json = await res.json(); } catch (e) { /* respons bukan JSON */ }
        if (!res.ok) {
            var galat = new Error(json.pesan || (json.errors ? Object.values(json.errors)[0][0] : '') || json.message || 'Terjadi kesalahan. Coba lagi.');
            galat.status = res.status;
            throw galat;
        }
        return json;
    }

    function dibatalkan(e) { return e && (e.name === 'NotAllowedError' || e.name === 'AbortError'); }

    w.Passkey = {
        /** true bila perangkat punya Face ID / sidik jari / PIN perangkat yang bisa dipakai (dan halaman aman). */
        tersedia: async function () {
            try {
                return !!(w.isSecureContext && w.PublicKeyCredential &&
                    await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable());
            } catch (e) { return false; }
        },

        /** Masuk dengan biometrik. Mengembalikan URL tujuan, atau null bila dibatalkan pengguna. */
        masuk: async function (u) {
            try {
                var opsi = (await kirim(u.opsi, {}, u.token)).publicKey;
                var kred = await navigator.credentials.get({ publicKey: {
                    challenge: keBuffer(opsi.challenge),
                    rpId: opsi.rpId,
                    timeout: opsi.timeout,
                    userVerification: opsi.userVerification,
                    allowCredentials: []
                } });
                var r = kred.response;
                var hasil = await kirim(u.verifikasi, {
                    id: kred.id,
                    response: {
                        clientDataJSON: keB64u(r.clientDataJSON),
                        authenticatorData: keB64u(r.authenticatorData),
                        signature: keB64u(r.signature),
                        userHandle: r.userHandle ? keB64u(r.userHandle) : null
                    }
                }, u.token);
                return hasil.redirect;
            } catch (e) {
                if (dibatalkan(e)) { return null; }
                throw e;
            }
        },

        /** Mendaftarkan perangkat ini. Mengembalikan URL tujuan, atau null bila dibatalkan pengguna. */
        daftar: async function (u, password, nama) {
            try {
                var o = (await kirim(u.opsi, { password: password }, u.token)).publicKey;
                var kred = await navigator.credentials.create({ publicKey: {
                    challenge: keBuffer(o.challenge),
                    rp: o.rp,
                    user: { id: keBuffer(o.user.id), name: o.user.name, displayName: o.user.displayName },
                    pubKeyCredParams: o.pubKeyCredParams,
                    authenticatorSelection: o.authenticatorSelection,
                    attestation: o.attestation,
                    timeout: o.timeout,
                    excludeCredentials: o.excludeCredentials.map(function (c) { return { type: c.type, id: keBuffer(c.id) }; })
                } });
                var hasil = await kirim(u.simpan, {
                    nama: nama || '',
                    transports: kred.response.getTransports ? kred.response.getTransports() : [],
                    response: {
                        clientDataJSON: keB64u(kred.response.clientDataJSON),
                        attestationObject: keB64u(kred.response.attestationObject)
                    }
                }, u.token);
                return hasil.redirect;
            } catch (e) {
                if (dibatalkan(e)) { return null; }
                if (e.name === 'InvalidStateError') { e.message = 'Perangkat ini sudah terdaftar.'; }
                throw e;
            }
        }
    };
})(window);
