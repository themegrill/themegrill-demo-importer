import { X } from 'lucide-react';
import React, { useRef, useState } from 'react';
import { queryClient } from '../../../../../../lib/query-client';
import { Demo, PageWithSelection, PluginItem } from '../../../../../../lib/types';
import { useLocalizedData } from '../../../../../../LocalizedDataContext';
import { Dialog, DialogClose, DialogContent } from '../../../../../ui/Dialog';
import {
	cleanupQueryOptions,
	describeImportFailure,
	getFriendlyImportErrorMessage,
	ImportErrorReportResult,
	ImportFailure,
	importDemo,
	localizedDataQueryOptions,
	reportImportError,
	saveTrackingConsent,
} from '../../../../api/import.api';
import DialogConfirm from './DialogConfirm';
import DialogImported from './DialogImported';
import DialogImportFailed from './DialogImportFailed';
import DialogImporting from './DialogImporting';
import DialogPro from './DialogPro';

type Props = {
	demo: Demo;
	plugins: PluginItem[];
	siteLogoId: number;
	pages: PageWithSelection[];
	open: boolean;
	setOpen: React.Dispatch<React.SetStateAction<boolean>>;
	onOpen: () => void;
	onClose: () => void;
	setShowSidebar: React.Dispatch<React.SetStateAction<boolean>>;
	isPagesSelected: boolean;
	colorPalette: string[] | [];
	typography: string[] | [];
};

const StartImport = ({
	demo,
	plugins,
	siteLogoId,
	pages,
	onOpen,
	onClose,
	open,
	setOpen,
	setShowSidebar,
	isPagesSelected,
	colorPalette,
	typography,
}: Props) => {
	const { localizedData, setLocalizedData } = useLocalizedData();

	const IMPORT_ACTIONS = {
		'install-plugins': {
			progressWeight: 15,
			importDetail: 'Installing required plugins...',
		},
		'import-content': {
			progressWeight: 5,
			importDetail: 'Parsing content XML...',
		},
		'import-content-posts': {
			progressWeight: 25,
			importDetail: 'Importing posts and pages...',
		},
		'import-media': {
			progressWeight: 30,
			importDetail: 'Importing media files...',
		},
		'import-customizer': {
			progressWeight: 10,
			importDetail: 'Importing customizer and site settings...',
		},
		'import-widgets': {
			progressWeight: 10,
			importDetail: 'Importing widgets...',
		},
		complete: {
			progressWeight: 5,
			importDetail: 'Completing setup and finalizing settings... ',
		},
	};

	// 100 is reserved for a finished import — it switches the dialog to the success state.
	const MAX_IN_PROGRESS = 99;

	const [importAction, setImportAction] = useState<null | keyof typeof IMPORT_ACTIONS>(null);
	const [importProgress, setImportProgress] = useState(0);
	const [importProgressImportDetail, setImportProgressImportDetail] =
		useState('Initializing import...');
	const [isImportFailed, setIsImportFailed] = useState(false);
	const [importErrorMessage, setImportErrorMessage] = useState<string | null>(null);
	const [importFailure, setImportFailure] = useState<ImportFailure | null>(null);
	const [errorReport, setErrorReport] = useState<ImportErrorReportResult | null>(null);
	const isImportRunning = useRef(false);
	// The contribution choice made in the confirm dialog, reused by Try Again.
	const allowContributionRef = useRef(false);

	const clampProgress = (value: number) =>
		Math.min(MAX_IN_PROGRESS, Math.max(0, Math.round(value)));

	const checkThemeExists = (demo: Demo) => {
		const proTheme = demo?.theme_slug + '-pro';
		if (demo?.theme_slug === 'zakra') {
			if (localizedData.zakra_pro_installed) {
				return true;
			}
			return false;
		}
		const themeExists = localizedData.installed_themes.includes(proTheme);
		return themeExists;
	};

	const handleInstallation = async (allowContribution: boolean = false) => {
		// A second run (double click on confirm, or a retry while one is still in
		// flight) would advance the same progress bar twice and push it past 100%.
		if (isImportRunning.current) {
			return;
		}
		isImportRunning.current = true;

		try {
			await runImport(allowContribution);
		} finally {
			isImportRunning.current = false;
		}
	};

	const runImport = async (allowContribution: boolean) => {
		allowContributionRef.current = allowContribution;
		await saveTrackingConsent({ allowContribution });
		setShowSidebar(false);
		const selectedPlugins = plugins
			.filter((plugin) => plugin.isSelected === true)
			.map((plugin) => plugin.plugin);
		let selectedPages: PageWithSelection[] = [];

		if (isPagesSelected) {
			selectedPages = pages.filter((page) => page.isSelected === true);
		}

		const results: Record<keyof typeof IMPORT_ACTIONS, any> = {
			'install-plugins': null,
			'import-content': null,
			'import-content-posts': null,
			'import-media': null,
			'import-customizer': null,
			'import-widgets': null,
			complete: null,
		};

		const baseParams = {
			demo: demo,
			selectedPlugins: selectedPlugins,
			siteLogoId: siteLogoId,
			selectedPages: selectedPages,
			isPagesSelected: isPagesSelected,
			colorPalette: colorPalette,
			typography: typography,
		};

		let pluginFailures: { slug: string; message: string }[] = [];

		for (const key in IMPORT_ACTIONS) {
			const action = key as keyof typeof IMPORT_ACTIONS;
			setImportAction(action);
			setImportProgressImportDetail(IMPORT_ACTIONS[action]?.importDetail ?? '');
			try {
				const batchedActions = ['import-content-posts', 'import-media'] as const;
				if ((batchedActions as readonly string[]).includes(action)) {
					// Batch loop — call until server signals done.
					const actionKeys = Object.keys(IMPORT_ACTIONS);
					const progressBase = actionKeys
						.slice(0, actionKeys.indexOf(action))
						.reduce((sum, k) => sum + (IMPORT_ACTIONS[k as keyof typeof IMPORT_ACTIONS]?.progressWeight ?? 0), 0);
					const actionWeight = IMPORT_ACTIONS[action]?.progressWeight ?? 0;
					let total = 0;
					let remaining = 0;

					while (true) {
						const batchData = await importDemo({ ...baseParams, action });
						if (!batchData) throw new Error(`Empty response from ${action}`);
						results[action] = batchData;
						total = batchData.total ?? total;
						remaining = batchData.remaining ?? 0;

						if (total > 0) {
							const imported = Math.min(total, Math.max(0, total - remaining));
							setImportProgress(clampProgress(progressBase + (imported / total) * actionWeight));
						}

						if (batchData.done) break;
					}
				} else {
					const params = { ...baseParams, action };
					// Import steps mutate the site — never reuse a cached react-query
					// response (e.g. a prior Companion Elementor failure).
					const data = await importDemo(params);
					results[action] = data;

					// `install-plugins` returns 200 even when individual plugins fail
					// (PluginImporter handles WP.org fetch/download/activation errors
					// gracefully, per-plugin, rather than throwing) — check for those
					// here, or a failed plugin install silently passes as if nothing
					// happened and the wizard proceeds anyway.
					if (action === 'install-plugins' && Array.isArray(data)) {
						const failed = data
							.map((entry: Record<string, { status: string; message: string }>) => {
								const [slug, result] = Object.entries(entry)[0] ?? [];
								return result?.status === 'error' ? `${slug}: ${result.message}` : null;
							})
							.filter(Boolean);

						if (failed.length > 0) {
							pluginFailures = data
								.map((entry: Record<string, { status: string; message: string }>) => {
									const [slug, result] = Object.entries(entry)[0] ?? [];
									return result?.status === 'error'
										? { slug: String(slug), message: String(result.message ?? '') }
										: null;
								})
								.filter(Boolean) as { slug: string; message: string }[];
							throw new Error(`Failed to install plugin(s) — ${failed.join('; ')}`);
						}
					}

					if (action === 'complete') {
						const localizedResponse = await queryClient.ensureQueryData(
							localizedDataQueryOptions({}),
						);
						setLocalizedData(localizedResponse);
						setImportProgress(100);
					} else {
						setImportProgress((prev) =>
							clampProgress(prev + (IMPORT_ACTIONS[action]?.progressWeight ?? 0)),
						);
					}
				}
			} catch (e) {
				setImportAction(null);
				setImportProgress(0);
				setImportErrorMessage(getFriendlyImportErrorMessage(e));
				setErrorReport(null);
				setIsImportFailed(true);
				const builder =
					(localizedData?.data?.demos ?? []).find((d: { slug: string }) => d.slug === demo.slug)
						?.pagebuilder ?? '';
				const failure = await describeImportFailure(e, action, demo, builder, pluginFailures);
				setImportFailure(failure);
				// Sent only if the site owner opted in; otherwise the dialog offers a button.
				reportImportError(failure, 'auto')
					.then(setErrorReport)
					.catch(() => setErrorReport({ sent: false, reason: 'request_failed' }));
				break;
			}
		}
	};

	const handleTryAgain = () => {
		let key: 'install-plugins' = 'install-plugins';
		const step = IMPORT_ACTIONS[key]!;
		setImportAction(key);
		setImportProgressImportDetail(step.importDetail);
		setImportProgress(0);
		setIsImportFailed(false);
		setImportErrorMessage(null);
		setImportFailure(null);
		setErrorReport(null);
		queryClient.clear();
		// Keep the choice from the confirm dialog; passing false here used to opt the site out on retry.
		handleCleanup(allowContributionRef.current);
	};

	const handleCleanup = async (allowContribution: boolean = false) => {
		const response = await queryClient.ensureQueryData(cleanupQueryOptions());
		if (response.success) {
			setImportProgress(0);
		}
		handleInstallation(allowContribution);
	};

	const renderDialog = () => {
		if (isImportFailed) {
			return (
				<DialogImportFailed
					handleTryAgain={handleTryAgain}
					errorMessage={importErrorMessage}
					failure={importFailure}
					report={errorReport}
					onReportChange={setErrorReport}
				/>
			);
		}

		if (demo?.premium) {
			if (checkThemeExists(demo)) {
				if (
					!(demo?.theme_slug === 'zakra'
						? localizedData.zakra_pro_activated
						: demo?.theme_slug + '-pro' === localizedData.current_theme)
				) {
					return <DialogPro demo={demo} proUpgrade={false} proActivate={true} setOpen={setOpen} />;
				}
			} else {
				return <DialogPro demo={demo} proUpgrade={true} proActivate={false} setOpen={setOpen} />;
			}
		}
		if (!importAction) {
			return <DialogConfirm onConfirm={handleInstallation} />;
		}
		if (importProgress !== 100) {
			return (
				<DialogImporting
					importProgress={importProgress}
					importProgressImportDetail={importProgressImportDetail}
				/>
			);
		}
		return <DialogImported demo={demo} />;
	};

	return (
		<Dialog
			open={open}
			onOpenChange={(v) => {
				if (v) {
					onOpen();
				} else {
					onClose();
				}
			}}
		>
			<DialogContent
				onInteractOutside={(e) => e.preventDefault()}
				className="border-solid border-[#D3D3D3] rounded-md z-[50000] px-0 py-0 gap-0 max-w-[300px] sm:max-w-[574px]"
				style={{ boxShadow: '0 20px 40px 0 rgba(37, 99, 235, 0.10)' }}
			>
				{!importAction && (
					<DialogClose asChild>
						<button
							type="button"
							className="absolute right-4 top-4 bg-transparent border-0 cursor-pointer"
							aria-label="Close"
						>
							<X size={18} color="#909090" />
						</button>
					</DialogClose>
				)}
				{renderDialog()}
			</DialogContent>
		</Dialog>
	);
};

export default StartImport;
