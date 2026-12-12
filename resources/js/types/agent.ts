/** The chat picker and conversation history never include the private instructions or filter. */
export type AgentChoice = {
    id: string;
    name: string;
    version: number;
};

export type AgentProfile = AgentChoice & {
    persona: string;
    guardrails: string | null;
    blocked_phrases: string[];
    tools_enabled: boolean;
};

export type AgentSummary = AgentChoice & {
    phrase_count: number;
    tools_enabled: boolean;
};
