import { Head, Link, useForm } from '@inertiajs/react';
import { BookOpen, ShieldCheck } from 'lucide-react';
import AgentProfileController from '@/actions/App/Http/Controllers/AgentProfileController';
import { AdminPage } from '@/components/admin-page';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { phraseLines } from '@/lib/agents';
import type { AgentProfile } from '@/types';

export default function AgentEditor({ agent }: { agent: AgentProfile | null }) {
    const title = agent ? 'Edit agent' : 'New agent';
    const form = useForm({
        name: agent?.name ?? '',
        persona: agent?.persona ?? '',
        guardrails: agent?.guardrails ?? '',
        blocked_phrases: agent?.blocked_phrases.join('\n') ?? '',
        tools_enabled: agent?.tools_enabled ?? false,
        version: agent?.version,
    });
    const { data, setData, errors } = form;
    const phrases = phraseLines(data.blocked_phrases);
    const phraseError =
        errors.blocked_phrases ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('blocked_phrases.'),
        )?.[1];
    const tooLong = phrases.some((phrase) => Array.from(phrase).length > 120);

    return (
        <>
            <Head title={title} />
            <AdminPage
                title={title}
                description={
                    agent
                        ? 'Your changes apply to new chats. Existing conversations keep their original settings.'
                        : 'Only you can use this agent. It uses the model you choose in Connections.'
                }
            >
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.transform(({ version, ...fields }) => ({
                            ...fields,
                            blocked_phrases: phrases,
                            ...(version === undefined ? {} : { version }),
                        }));
                        form.submit(
                            agent
                                ? AgentProfileController.update(agent.id)
                                : AgentProfileController.store(),
                            { preserveScroll: 'errors' },
                        );
                    }}
                    className="rounded-xl border bg-card"
                >
                    <div className="grid divide-y lg:grid-cols-[3fr_2fr] lg:divide-x lg:divide-y-0">
                        <div className="min-w-0 space-y-6 p-5 sm:p-7">
                            <div className="grid gap-2">
                                <Label htmlFor="agent-name">Agent name</Label>
                                <Input
                                    id="agent-name"
                                    placeholder="Writing coach"
                                    required
                                    maxLength={80}
                                    value={data.name}
                                    onChange={(event) =>
                                        setData('name', event.target.value)
                                    }
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="persona">Persona</Label>
                                <p
                                    id="persona-hint"
                                    className="text-sm text-muted-foreground"
                                >
                                    Describe the agent’s role, tone and
                                    approach.
                                </p>
                                <Textarea
                                    id="persona"
                                    aria-describedby="persona-hint"
                                    required
                                    rows={5}
                                    maxLength={4000}
                                    placeholder="You’re a supportive editor. Start with what works, then suggest one concrete improvement at a time."
                                    value={data.persona}
                                    onChange={(event) =>
                                        setData('persona', event.target.value)
                                    }
                                />
                                <InputError message={errors.persona} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="guardrails">
                                    Written guardrails
                                </Label>
                                <p
                                    id="rules-hint"
                                    className="text-sm text-muted-foreground"
                                >
                                    Tell the model what to avoid and how to
                                    respond when it reaches a limit.
                                </p>
                                <Textarea
                                    id="guardrails"
                                    aria-describedby="rules-hint"
                                    rows={4}
                                    maxLength={2000}
                                    placeholder="Keep the author’s meaning. Never invent facts or quotes. Ask for a source if one is missing."
                                    value={data.guardrails}
                                    onChange={(event) =>
                                        setData(
                                            'guardrails',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={errors.guardrails} />
                            </div>
                            <p className="text-xs leading-5 text-muted-foreground">
                                Your model receives the persona and written
                                rules as guidance. It can make mistakes. Keep
                                passwords and other secrets out of these fields.
                            </p>
                        </div>
                        <div className="min-w-0 space-y-6 p-5 sm:p-7">
                            <h2 className="flex items-center gap-2 font-semibold">
                                <ShieldCheck className="size-5 text-primary" />
                                Enforced by the app
                            </h2>
                            <div className="grid gap-2">
                                <Label htmlFor="phrases">Blocked phrases</Label>
                                <p
                                    id="phrases-hint"
                                    className="text-sm leading-5 text-muted-foreground"
                                >
                                    List one phrase per line. Messages
                                    containing a match are rejected before
                                    saving or sending to the model. Matches
                                    ignore case and extra spaces.
                                </p>
                                <Textarea
                                    id="phrases"
                                    rows={5}
                                    aria-describedby="phrases-hint phrases-limit"
                                    placeholder={
                                        'credit card number\nprivate key'
                                    }
                                    value={data.blocked_phrases}
                                    onChange={(event) =>
                                        setData(
                                            'blocked_phrases',
                                            event.target.value,
                                        )
                                    }
                                />
                                <p
                                    id="phrases-limit"
                                    className="text-xs text-muted-foreground"
                                >
                                    {phrases.length} of 32 phrases · 120
                                    characters each
                                </p>
                                <InputError
                                    message={
                                        phrases.length > 32
                                            ? 'Use 32 phrases or fewer.'
                                            : tooLong
                                              ? 'Shorten each phrase to 120 characters or fewer.'
                                              : phraseError
                                    }
                                />
                            </div>
                            <div className="space-y-2 border-t pt-5">
                                <div className="flex items-center justify-between gap-2">
                                    <Label
                                        htmlFor="tools"
                                        className="flex items-center gap-2"
                                    >
                                        <BookOpen className="size-4" /> Tool
                                        access
                                    </Label>
                                    <button
                                        type="button"
                                        role="switch"
                                        id="tools"
                                        aria-checked={data.tools_enabled}
                                        aria-describedby="tools-hint"
                                        className="group inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-muted-foreground p-0.5 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 aria-checked:bg-primary"
                                        onClick={() =>
                                            setData(
                                                'tools_enabled',
                                                !data.tools_enabled,
                                            )
                                        }
                                    >
                                        <span className="size-5 rounded-full bg-card shadow-sm group-aria-checked:translate-x-5 motion-safe:transition-transform" />
                                    </button>
                                </div>
                                <p
                                    id="tools-hint"
                                    className="text-sm leading-5 text-muted-foreground"
                                >
                                    {data.tools_enabled
                                        ? 'The agent can look up read-only sample records when the server permits it.'
                                        : 'This agent cannot use tools. Turn on to allow the read-only sample lookup.'}
                                </p>
                                <InputError message={errors.tools_enabled} />
                            </div>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center justify-end gap-3 border-t p-5 sm:px-7">
                        <InputError
                            role="alert"
                            className="mr-auto"
                            message={errors.version}
                        />
                        <Button variant="ghost" asChild>
                            <Link href={AgentProfileController.index()}>
                                Cancel
                            </Link>
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                form.processing ||
                                phrases.length > 32 ||
                                tooLong
                            }
                        >
                            {form.processing
                                ? 'Saving…'
                                : agent
                                  ? 'Save changes'
                                  : 'Create agent'}
                        </Button>
                    </div>
                </form>
            </AdminPage>
        </>
    );
}

AgentEditor.layout = {
    breadcrumbs: [{ title: 'Agents', href: AgentProfileController.index() }],
};
