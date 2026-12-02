// MODULE: Listings (frontend)
// WHY: The browser repeats the server's photo limits only to save a round trip.
// The server (ListingPhotoRules) always has the final say.

export const PHOTO_LIMIT = 10;
export const PHOTO_MAX_KB = 5120;
export const PHOTO_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
export const PHOTO_ACCEPT = PHOTO_MIMES.join(',');

// Returns an Arabic message when the file is not acceptable, or null when it is fine.
export function photoProblem(file: File): string | null {
    if (!PHOTO_MIMES.includes(file.type)) {
        return 'الصور المسموحة بصيغة JPG أو PNG أو WebP فقط.';
    }

    if (file.size > PHOTO_MAX_KB * 1024) {
        return `حجم الصورة يجب ألا يتجاوز ${PHOTO_MAX_KB / 1024} ميجابايت.`;
    }

    return null;
}

export function limitMessage(remaining: number): string {
    return remaining <= 0
        ? `وصل الإعلان للحد الأقصى وهو ${PHOTO_LIMIT} صور.`
        : `الحد الأقصى ${PHOTO_LIMIT} صور. يمكنك إضافة ${remaining} صورة أخرى فقط.`;
}
