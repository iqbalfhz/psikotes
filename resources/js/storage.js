// localStorage bisa penuh atau diblokir browser (DOMException). Kegagalan itu dicatat lalu dilaporkan lewat nilai kembalian;
// error lain tetap dilempar.
function warnIfStorageError(error) {
    if (!(error instanceof DOMException)) {
        throw error;
    }

    console.warn('localStorage tidak bisa dipakai:', error);
}

export function readStorage(key) {
    try {
        return localStorage.getItem(key);
    } catch (error) {
        warnIfStorageError(error);

        return null;
    }
}

export function writeStorage(key, value) {
    try {
        localStorage.setItem(key, value);

        return true;
    } catch (error) {
        warnIfStorageError(error);

        return false;
    }
}

export function removeStorage(key) {
    try {
        localStorage.removeItem(key);
    } catch (error) {
        warnIfStorageError(error);
    }
}
