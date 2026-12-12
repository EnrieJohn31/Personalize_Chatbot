import { Link } from '@inertiajs/react';
import { Bot, ChevronDown, Plus, Settings2 } from 'lucide-react';
import AgentProfileController from '@/actions/App/Http/Controllers/AgentProfileController';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { AgentChoice } from '@/types';

type Props = {
    agents: AgentChoice[];
    selected: AgentChoice | null;
    onSelect: (agent: AgentChoice | null) => void;
    disabled: boolean;
    pinned: boolean;
};

export function AgentPicker({
    agents,
    selected,
    onSelect,
    disabled,
    pinned,
}: Props) {
    if (pinned) {
        return (
            selected && (
                <span
                    className="mr-auto flex min-w-0 items-center gap-1.5 pl-2 text-xs text-muted-foreground"
                    title={
                        selected.name + ' · Start a new chat to change agents.'
                    }
                >
                    <Bot className="size-4 shrink-0" />
                    <span className="truncate">{selected.name}</span>
                    <span>v{selected.version}</span>
                </span>
            )
        );
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    className="mr-auto min-w-0 text-xs"
                    disabled={disabled}
                >
                    <Bot />
                    <span className="sr-only">Choose agent</span>
                    <span className="truncate">
                        {selected?.name ?? 'Default assistant'}
                    </span>
                    <ChevronDown className="size-3.5 text-muted-foreground" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                side="top"
                align="start"
                className="w-64 max-w-[90vw]"
            >
                <DropdownMenuLabel>Agent for this chat</DropdownMenuLabel>
                <DropdownMenuRadioGroup
                    className="max-h-[38dvh] overflow-y-auto"
                    value={selected?.id ?? 'default'}
                    onValueChange={(id) =>
                        onSelect(
                            agents.find((agent) => agent.id === id) ?? null,
                        )
                    }
                >
                    <DropdownMenuRadioItem value="default">
                        Default assistant
                    </DropdownMenuRadioItem>
                    {agents.map((agent) => (
                        <DropdownMenuRadioItem key={agent.id} value={agent.id}>
                            <span className="truncate">{agent.name}</span>
                            <span className="ml-auto text-xs text-muted-foreground">
                                v{agent.version}
                            </span>
                        </DropdownMenuRadioItem>
                    ))}
                </DropdownMenuRadioGroup>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    {agents.length === 0 ? (
                        <Link href={AgentProfileController.create()}>
                            <Plus /> Create agent
                        </Link>
                    ) : (
                        <Link href={AgentProfileController.index()}>
                            <Settings2 /> Manage agents
                        </Link>
                    )}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
