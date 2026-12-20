---
tags: [module, chat, realtime]
status: built on the development PC, not committed, not deployed
last_updated: 2026-12-18
related_files:
  - app/Services/ChatService.php
  - app/Http/Controllers/ChatController.php
  - app/Http/Controllers/Admin/ChatController.php
  - app/Http/Controllers/Admin/ChatSettingsController.php
  - resources/js/pages/Admin/ChatSettings/Index.tsx
  - app/Http/Requests/StoreChatMessageRequest.php
  - app/Models/ChatThread.php
  - app/Models/ChatMessage.php
  - app/Events/ChatMessageSent.php
  - app/Notifications/ChatMessageNotification.php
  - app/Notifications/ChatUnreadEmailNotification.php
  - app/Console/Commands/EmailUnreadChats.php
  - app/Models/AppSetting.php
  - database/migrations/2026_12_18_000100_add_email_alerts_to_chat.php
  - database/migrations/2026_12_18_000000_create_chat_tables.php
  - resources/js/pages/Employee/Chat/Index.tsx
  - resources/js/pages/Admin/Chat/Index.tsx
  - resources/js/components/chat/chat-thread.tsx
  - resources/js/hooks/use-chat-live.ts
  - resources/js/hooks/use-chat-unread.ts
  - resources/js/types/chat.ts
  - tests/Feature/Chat/ChatTest.php
  - tests/Feature/Chat/ChatEmailTest.php
---

# Chat (HR with employees and applicants)

One chat per employee **or applicant** with HR (decided 2026-12-18: both sides may write first, same as employees; an applicant's chat has the same rules, 2000 characters, 10 a minute and 200 a day, bell, live push and email alert). A person hired from applicant to employee keeps the same chat (it hangs on their user id). **Every HR staff member (admin and superadmin) shares it**: they all see the same chats and any of them can answer. Text only. It is what the **Message** button on an employee's profile opens ([[Profile]]).

Not built: chat between two employees, attachments, "typing…", "seen" ticks, an email copy of every message (only the unread-count email above), edit or delete, a live refresh of the unread dot in another HR tab after someone opens the chat.

## Screens
| Who | Menu item and address | What it shows |
|---|---|---|
| Employee | **Messages**, `/messages` | one chat called "HR"; the answering staff member's name is on each HR message; a line says HR staff can read it |
| HR, superadmin | **Messages**, `/admin/messages` | left: every chat, newest first, search by first or last name, 30 per page, a red dot and bold text when unread, "HR:" before the preview when HR spoke last; right: the open chat with a **Profile** button. On a phone the list and the chat are separate screens (**All chats** goes back) |
| HR, superadmin | `/admin/messages/{employee}` | an employee's chat, even if nobody has written yet (the chat row is created by the first message) |

- **Starting a chat from HR's search**: typing a name in the search box also lists, under **Start a new chat**, up to 10 employees and up to 10 applicants with no chat yet (an applicant row has an **Applicant** tag and shows `Applicant · email` to tell two people of one name apart; an applicant with an unverified email or revoked access gets the same amber note; each employee row shows employee number, position and division so HR can pick the right person; one who cannot sign in yet shows an amber note: "Waiting for approval", "Has not verified their email yet", "Access was revoked" or "Account is inactive", and the chat still opens, they see it once they can sign in; people who can sign in are listed first). Clicking an employee opens their chat panel (the chat row is created by the first message); the **Profile** button in the chat header and the position and division line confirm who it is. The search matches every word typed against first, middle or last name, in any order ("reyes ana" finds Ana Reyes); `?q[]=` in the address counts as no search.
- Messages show bubbles by day; **Enter** sends, **Shift+Enter** adds a line; limit **2000** characters (the counter shows in the last 200); the page follows new messages only while the reader is at the bottom; **Show earlier messages** loads 50 more (the newest 50 load first, at most 500).
- The **Message** button on `/profile/{id}` is a link for HR (admin or superadmin) opening an **employee's** profile (`canMessage` from `UserProfileController::show`); not on one's own profile or an applicant's profile. For an applicant, the **Message** button is on HR's applicant page (`/admin/applicants/{id}`, next to Hire), and the chat panel's **Profile** button opens that page. In the inbox an applicant's chat carries an **Applicant** tag and the panel says "Applicant" where an employee shows position and division.

## Rules
- Who: `/messages` needs role `employee` or `applicant` (`RestrictApplicants` lets `chat.*` through, so an applicant gets only this page and its post, never HR's inbox or another chat); HR routes need `admin|superadmin`. HR can only open or write to accounts with the `employee` or `applicant` role (404 otherwise, e.g. another HR account). The applicant's menu has **Messages** with the same red count.
- Send (employee or applicant side): 10 messages a minute and 200 a day per person (`throttle:10,1` and `throttle:200,1440,chat-day`, own counter because anyone can open an applicant account; changed 2026-12-18 from 30 a minute). HR's reply route is still 30 a minute; empty, blank and over-2000 messages are refused.
- **Unread** is kept as message ids, not times: a side has unread messages when the other side's last message id is higher than the id it has read up to (`chat_threads`). HR's read mark is shared: when one staff member opens a chat it is read for all of HR. Answering a chat counts as having read what came before.
- Opening a chat page marks it read (and that person's bell entry for it). A browser pre-loading the page (`Purpose: prefetch`) does not; the Messages menu link also has pre-loading switched off (`noPrefetch`).
- **Bell and badge**: a bell entry (`ChatMessageNotification`, database only, not queued) is made **once per unread run**: only when the other side had nothing unread before this message. HR staff who still have an older unread bell entry for the same chat do not get a second one. Text: "You have a new message from HR." (employee, link `/messages`) and "{Name} sent a message to HR." (HR, link `/admin/messages/{id}`). The red count on the **Messages** menu item is the shared prop `unreadChatCount` (HR: chats with an unread employee message; employee: 0 or 1).
- Deleting an employee deletes their chat. Deleting an HR account keeps its messages, shown as plain "HR".

## Email alerts (HR's switch)
- The switch **Email employees about unread messages** is in the HR **Settings** menu, page **Chat Email Alerts** (`/admin/settings/chat`, HR and superadmin; `GET` shows it, `PUT` saves; `ChatSettingsController`, page `Admin/ChatSettings/Index.tsx`). It is not on the Messages page. It starts **off**. One switch for the whole system, kept in `app_settings` (key `chat.email_unread`).
- When on, the scheduler runs `chat:email-unread` every 5 minutes (`ChatService::emailUnread`). An employee whose HR messages have stayed unread for **10 minutes** gets **one email** ("You have 3 unread messages from HR", a button **Open Messages**). The count is HR's messages after the last one they read. The email never shows the message text. It is queued, so the queue worker must run.
- **Once per unread run**: `chat_threads.employee_emailed_id` remembers the newest HR message already emailed about; no new email until the employee has read the chat (`employee_emailed_id <= employee_read_id` is the condition). An employee who reads the chat live within 10 minutes is never emailed. Messages sent while the switch was off count when it is switched on (an employee with unread HR messages is emailed at the next run).
- Only people who can sign in are emailed (approved, email verified, profile active); one waiting for approval is emailed after approval if the messages are still unread. Two runs at once cannot both send (the chat row is claimed first). If the queued email later fails it is not retried.
- Employees' messages to HR are **not** emailed (HR gets the bell and the menu badge).

## Live updates
No channel of its own: `ChatMessageSent` (`chat-message`) goes to `user.{employeeId}` and `admin.notifications`, both private and already authorized ([[Dashboard-and-Notifications]]). The push carries **no message text**: `employee_id`, `from`, `new_unread`, and the bell text and link for each side. `app-sidebar-header.tsx` turns it into the window events `chat:message` (open chat pages reload their messages through `hooks/use-chat-live.ts`, waiting while the tab is hidden), `chat:unread-bump` (menu badge, `hooks/use-chat-unread.ts`) and `notif:new-notification` (bell). No bump when the person is looking at that very chat, or for the sender's own other tabs. If the live server is down the message is still saved (the error is reported) and shows after a reload.

## Data ([[Database]])
`chat_threads` (one per employee: `employee_id` unique, cascade; `last_message_at`, `last_preview`, `last_from_employee`, `last_employee_message_id`, `last_hr_message_id`, `employee_read_id`, `hr_read_id`, `employee_emailed_id`) and `chat_messages` (`chat_thread_id` cascade, `sender_id?` set null on delete, `body`). Migration `2026_12_18_000000_create_chat_tables`, run on the development database 2026-12-18 (batch 12); **not on the live server**. The email switch added `app_settings` and `chat_threads.employee_emailed_id` in `2026_12_18_000100_add_email_alerts_to_chat` (run on the development database 2026-12-18, batch 13; not on the live server).

## Code
`ChatService` does the work (`send` in a transaction with the chat row locked, `markReadOnView`, `messagesFor`, `inbox`, `unreadCountFor`); `ChatController` (employee) and `Admin/ChatController` (HR) validate and answer; both use `StoreChatMessageRequest`. Routes: [[API]].

## Tests
`tests/Feature/Chat/ChatTest.php`. List: [[Tests]].

## Open items
- Run both migrations on the live server when this is deployed (the menu asks for the unread count on every page, so **a missing migration breaks every signed-in page**).
- The unread dot and menu badge of a second HR tab refresh at its next page load or message, not the moment a colleague opens the chat; the bell entry of the other staff members stays unread until they open the chat or clear it.
- Email alerts need three things on the server: the **scheduler** (`schedule:run` every minute), the **queue worker**, and a **working mail sender** (the temporary Gmail account has a daily limit, see [[Operations]]). Tried on this PC with the mail log, not with a real mailbox.
- The live path was tried in two browsers against the development Reverb server on this PC; the live server's Reverb service has not been tried.
- With 1000+ applicants and both sides free to write first, HR's inbox may fill quickly on go-live; the only brake is the 30-a-minute limit per person. If it does, the option is "HR writes first, applicant replies" (not built).
