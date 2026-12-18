import { Outlet, createRootRoute } from '@tanstack/react-router';
import { AiFlowProvider } from '../ai/store/AiFlowContext';

export const Route = createRootRoute({
	component: RootComponent,
});

function RootComponent() {
	return (
		<AiFlowProvider>
			<Outlet />
		</AiFlowProvider>
	);
}
