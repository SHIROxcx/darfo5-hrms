/** One message in an employee's chat with HR. `from` is the side; HR staff are told apart by `sender_id`. */
export type ChatMessage = {
    id: number;
    from: 'employee' | 'hr';
    sender_id: number | null;
    sender_name: string | null;
    body: string;
    created_at: string;
};

/** The live push `.chat-message` (never carries the text; pages reload their messages from the server). */
export type ChatMessagePush = {
    employee_id: number;
    from: 'employee' | 'hr';
    /** The person on the other side had nothing unread before this message. */
    new_unread: boolean;
    for_employee: { message: string; url: string };
    for_hr: { message: string; url: string };
};
