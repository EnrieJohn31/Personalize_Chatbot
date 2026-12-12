import { router } from '@inertiajs/react';
import AgentProfileController from '@/actions/App/Http/Controllers/AgentProfileController';
import ChatPageController from '@/actions/App/Http/Controllers/ChatPageController';

type InertiaRouter = Pick<typeof router, 'on' | 'flushAll' | 'visit'>;

/**
 * Inertia reuses page data it already holds: a prefetched page for 30 seconds, and the copy kept in
 * browser history for Back and Forward. A change made in between, such as a deleted chat, would
 * then seem undone until a reload. Call once at startup, before the first page is shown.
 */
export function keepPagesFresh(
    inertia: InertiaRouter,
    onConversationGone: () => void,
): void {
    // An Inertia write only clears the prefetched copy of the page it lands on.
    inertia.on('finish', (event) => {
        const { visit } = event.detail;

        if (visit.method !== 'get' && visit.completed) {
            inertia.flushAll();
        }
    });

    // History can hold outdated agent versions as well as deleted conversations.
    inertia.on('navigate', (event) => {
        const { page, type } = event.detail;
        const agentsPage = page.component.startsWith('agents/');

        if (
            type !== 'history' ||
            (!agentsPage && page.component !== 'chat/index')
        ) {
            return;
        }

        inertia.visit(page.url, {
            replace: true,
            preserveScroll: true,
            onHttpException: (response) => {
                if (response.status !== 404) {
                    return;
                }

                if (agentsPage || page.props?.selected_agent_id) {
                    inertia.visit(AgentProfileController.index.url(), {
                        replace: true,
                    });
                } else {
                    onConversationGone();
                    inertia.visit(ChatPageController.index.url(), {
                        replace: true,
                    });
                }

                return false;
            },
        });
    });
}
