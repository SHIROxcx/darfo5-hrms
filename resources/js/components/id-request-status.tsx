import { StatusDot } from '@/components/status-dot';
import type { IdRequestStatus } from '@/types/id-request';

// Words beside every dot, so color is never the only sign.
const STATUS = {
    pending: { label: 'Waiting for HR', tone: 'amber' },
    returned: { label: 'Needs correction', tone: 'red' },
    ready: { label: 'Ready for pickup', tone: 'green' },
    claimed: { label: 'Claimed', tone: 'gray' },
} as const;

export default function IdRequestStatusLabel({
    status,
}: {
    status: IdRequestStatus;
}) {
    return (
        <StatusDot tone={STATUS[status].tone}>{STATUS[status].label}</StatusDot>
    );
}
