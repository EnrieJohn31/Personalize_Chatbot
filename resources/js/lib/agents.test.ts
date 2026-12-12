import { describe, expect, test } from 'vite-plus/test';
import { agentSelection, phraseLines } from '@/lib/agents';

describe('agent settings', () => {
    test('pasted phrase lists keep multi-word entries and literal punctuation', () => {
        expect(
            phraseLines('  account number\r\n\n.*\naccount number\n  0  '),
        ).toEqual(['account number', '.*', '0']);
        expect(phraseLines(' \n\t')).toEqual([]);
    });

    test('new chats send only the selected reference, or no profile for the default', () => {
        const agent = {
            id: 'id-1',
            version: 7,
            name: 'Guide',
            persona: 'Private instructions',
            tools_enabled: true,
        };
        expect(agentSelection(agent)).toEqual({
            agent_id: 'id-1',
            agent_version: 7,
        });
        expect(agentSelection(null)).toEqual({});
    });
});
