import type { ReactNode } from 'react';

/** Splits a text box into its lines, without list marks ("- ", "• ") and blank lines. */
const linesOf = (text: string | null) =>
    (text ?? '')
        .split('\n')
        .map((line) => line.replace(/^\s*[-*•]\s*/, '').trim())
        .filter(Boolean);

/** "Education: Graduate of..." shows "Education:" in bold, as in the job texts people write. */
function Line({ text }: { text: string }) {
    const match = text.match(/^([^:]{2,40}):\s+(.+)$/);

    return match ? (
        <>
            <strong className="font-semibold text-gray-900">{match[1]}:</strong>{' '}
            {match[2]}
        </>
    ) : (
        <>{text}</>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section>
            <h2 className="mb-3 text-lg font-bold text-gray-900">{title}</h2>
            {children}
        </section>
    );
}

function Bullets({ text }: { text: string }) {
    return (
        <ul className="list-disc space-y-3 pl-6 text-base leading-relaxed text-gray-700 marker:text-green-600">
            {linesOf(text).map((line, i) => (
                <li key={i}>
                    <Line text={line} />
                </li>
            ))}
        </ul>
    );
}

/** The three text parts of a job, shown the same way to applicants and to HR. A part with no text is left out. */
export default function JobText({
    description,
    duties,
    qualifications,
}: {
    description: string | null;
    duties: string | null;
    qualifications: string | null;
}) {
    return (
        <div className="space-y-8">
            {description?.trim() && (
                <Section title="About the role">
                    <p className="text-base leading-relaxed whitespace-pre-line text-gray-700">
                        {description}
                    </p>
                </Section>
            )}
            {duties?.trim() && (
                <Section title="What you'll do">
                    <Bullets text={duties} />
                </Section>
            )}
            {qualifications?.trim() && (
                <Section title="Who we're looking for">
                    <Bullets text={qualifications} />
                </Section>
            )}
        </div>
    );
}
