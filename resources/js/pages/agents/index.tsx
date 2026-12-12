import { Head, Link, useForm } from '@inertiajs/react';
import { Bot, MessageSquare, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import AgentProfileController from '@/actions/App/Http/Controllers/AgentProfileController';
import ChatPageController from '@/actions/App/Http/Controllers/ChatPageController';
import { AdminPage } from '@/components/admin-page';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useInitials } from '@/hooks/use-initials';
import type { AgentSummary } from '@/types';

export default function Agents({ agents }: { agents: AgentSummary[] }) {
    const initials = useInitials();
    const [removing, setRemoving] = useState<AgentSummary | null>(null);
    const deletion = useForm({});
    const create = (
        <Button asChild>
            <Link href={AgentProfileController.create()}>
                <Plus /> New agent
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Agents" />
            <AdminPage
                title="Agents"
                description="Choose an agent when you start a chat. Each conversation keeps the version it started with."
                actions={agents.length > 0 && create}
            >
                {agents.length === 0 ? (
                    <section className="flex flex-col items-center rounded-xl border bg-card px-5 py-14 text-center">
                        <div className="mb-5 rounded-xl bg-accent p-3 text-accent-foreground">
                            <Bot className="size-7" />
                        </div>
                        <h2 className="text-lg font-semibold">
                            Create your first agent
                        </h2>
                        <p className="mt-2 mb-6 max-w-sm text-sm leading-6 text-muted-foreground">
                            Give it a role and a voice, set rules for its
                            replies and decide which messages it can receive.
                        </p>
                        {create}
                    </section>
                ) : (
                    <ul className="divide-y rounded-xl border bg-card">
                        {agents.map((agent) => (
                            <li
                                key={agent.id}
                                className="flex flex-wrap items-center justify-between gap-4 p-5 sm:px-6"
                            >
                                <div className="flex min-w-0 flex-1 basis-60 items-center gap-4">
                                    <span
                                        aria-hidden="true"
                                        className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent font-semibold text-accent-foreground"
                                    >
                                        {initials(agent.name)}
                                    </span>
                                    <div className="min-w-0 space-y-1">
                                        <h2 className="text-base font-semibold wrap-anywhere">
                                            {agent.name}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            v{agent.version} ·{' '}
                                            {agent.tools_enabled
                                                ? 'Lookup allowed'
                                                : 'Tools off'}{' '}
                                            · {agent.phrase_count} blocked{' '}
                                            {agent.phrase_count === 1
                                                ? 'phrase'
                                                : 'phrases'}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-1">
                                    <Button
                                        asChild
                                        variant="outline"
                                        className="mr-2"
                                    >
                                        <Link
                                            href={ChatPageController.index({
                                                query: { agent: agent.id },
                                            })}
                                        >
                                            <MessageSquare /> Chat
                                            <span className="sr-only">
                                                {' '}
                                                with {agent.name}
                                            </span>
                                        </Link>
                                    </Button>
                                    <Button asChild variant="ghost">
                                        <Link
                                            href={AgentProfileController.edit(
                                                agent.id,
                                            )}
                                        >
                                            <Pencil /> Edit
                                            <span className="sr-only">
                                                {' '}
                                                {agent.name}
                                            </span>
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="text-muted-foreground hover:text-destructive"
                                        aria-label={'Delete ' + agent.name}
                                        onClick={() => setRemoving(agent)}
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </AdminPage>
            <Dialog
                open={removing !== null}
                onOpenChange={(open) => !open && setRemoving(null)}
            >
                {removing && (
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle className="wrap-anywhere">
                                Delete “{removing.name}”?
                            </DialogTitle>
                            <DialogDescription>
                                You won’t be able to choose this agent for new
                                chats. Existing conversations keep a copy of its
                                persona and guardrails.
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button variant="outline">Cancel</Button>
                            </DialogClose>
                            <Button
                                variant="destructive"
                                disabled={deletion.processing}
                                onClick={() =>
                                    deletion.delete(
                                        AgentProfileController.destroy.url(
                                            removing.id,
                                        ),
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => setRemoving(null),
                                        },
                                    )
                                }
                            >
                                Delete agent
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                )}
            </Dialog>
        </>
    );
}

Agents.layout = {
    breadcrumbs: [{ title: 'Agents', href: AgentProfileController.index() }],
};
