import type { AgentChoice } from '@/types';

export function phraseLines(text: string): string[] {
    return [
        ...new Set(
            text
                .split(/\r\n?|\n/)
                .map((line) => line.trim())
                .filter(Boolean),
        ),
    ];
}

/** Only a reference crosses the browser boundary. Laravel resolves the owned version. */
export function agentSelection(agent: AgentChoice | null) {
    return agent === null
        ? {}
        : { agent_id: agent.id, agent_version: agent.version };
}
