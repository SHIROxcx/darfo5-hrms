/**
 * The longest reason HR can give for withdrawing a memo, and the memo file limits. config/memos.php holds the same numbers on
 * the server; MemoLimitsParityTest fails if the two ever differ, so change them together.
 */
export const MEMO_MAX = {
    withdraw_reason: 255,
};

export const MEMO_FILE_MAX_MB = 10;
// MemoLimitsParityTest reads this list as one line, so Prettier must not split it.
// prettier-ignore
export const MEMO_FILE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];

/** AnnouncementController holds the same two; PostFormPagesTest fails if they ever differ. */
export const ANNOUNCEMENT_FILE_MAX_MB = 10;
// PostFormPagesTest reads this list as one line, so Prettier must not split it.
// prettier-ignore
export const ANNOUNCEMENT_FILE_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'gif', 'zip'];
