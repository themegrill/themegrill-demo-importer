import { useRouter } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Info } from 'lucide-react';
import { useState } from 'react';
import {
	ImportErrorReportResult,
	ImportFailure,
	reportImportError,
} from '../../../../api/import.api';
import { Button } from '../../../../../ui/Button';
import { DialogClose } from '../../../../../ui/Dialog';

const ErrorReport = ({
	failure,
	report,
	onReportChange,
}: {
	failure: ImportFailure;
	report: ImportErrorReportResult | null;
	onReportChange: (r: ImportErrorReportResult) => void;
}) => {
	const [isSending, setIsSending] = useState(false);
	const [preview, setPreview] = useState<Record<string, unknown> | null>(null);
	const [isPreviewOpen, setIsPreviewOpen] = useState(false);

	// Still waiting for the automatic attempt.
	if (!report) {
		return null;
	}

	if (report.sent || (report.reason === 'duplicate' && !isSending)) {
		return (
			<p className="text-[13px] leading-[20px] text-[#166534] bg-[#F0FDF4] rounded-md py-[10px] px-[16px] mb-[24px] text-left">
				{__(
					'An error report was sent to ThemeGrill to help us fix this. It contains no content, emails or site address.',
					'themegrill-demo-importer',
				)}
			</p>
		);
	}

	const send = async () => {
		setIsSending(true);
		try {
			onReportChange(await reportImportError(failure, 'user'));
		} catch {
			onReportChange({ sent: false, reason: 'request_failed' });
		} finally {
			setIsSending(false);
		}
	};

	const togglePreview = async () => {
		if (!isPreviewOpen && !preview) {
			try {
				const result = await reportImportError(failure, 'preview');
				setPreview(result.report ?? null);
			} catch {
				setPreview(null);
			}
		}
		setIsPreviewOpen(!isPreviewOpen);
	};

	return (
		<div className="text-left text-[13px] leading-[20px] text-[#6B6B6B] bg-[#F8FAFC] rounded-md py-[12px] px-[16px] mb-[24px]">
			<p className="m-0 mb-[8px]">
				{__(
					'Help us fix this: send an error report to ThemeGrill. It includes the demo, the failed step, the error, and your PHP, WordPress and plugin versions. No content, emails or site address.',
					'themegrill-demo-importer',
				)}
			</p>
			{report.reason === 'request_failed' && (
				<p className="m-0 mb-[8px] text-[#B91C1C]">
					{__('The report could not be sent. Please try again later.', 'themegrill-demo-importer')}
				</p>
			)}
			<div className="flex items-center gap-4">
				<Button
					className="px-4 h-[34px] text-[13px] font-semibold rounded-md bg-white text-[#2563EB] border border-[#2563EB] hover:bg-[#EFF6FF] cursor-pointer"
					onClick={send}
					disabled={isSending}
				>
					{isSending
						? __('Sending…', 'themegrill-demo-importer')
						: __('Send error report', 'themegrill-demo-importer')}
				</Button>
				<button
					type="button"
					className="p-0 border-0 bg-transparent text-[13px] text-[#2563EB] underline cursor-pointer"
					onClick={togglePreview}
					aria-expanded={isPreviewOpen}
				>
					{__('See what will be sent', 'themegrill-demo-importer')}
				</button>
			</div>
			{isPreviewOpen && (
				<pre className="mt-[10px] mb-0 max-h-[200px] overflow-auto text-[11px] leading-[16px] bg-white border border-[#E5E7EB] rounded p-[8px] whitespace-pre-wrap break-words">
					{preview
						? JSON.stringify(preview, null, 2)
						: __('Could not load the report preview.', 'themegrill-demo-importer')}
				</pre>
			)}
		</div>
	);
};

const DialogImportFailed = ({
	handleTryAgain,
	errorMessage,
	failure,
	report,
	onReportChange,
}: {
	handleTryAgain: () => void;
	errorMessage?: string | null;
	failure?: ImportFailure | null;
	report?: ImportErrorReportResult | null;
	onReportChange?: (r: ImportErrorReportResult) => void;
}) => {
	const router = useRouter();

	return (
		<div className="pt-[50px] pb-[55px] px-[40px] text-center">
			<div className="flex items-center justify-center gap-3 mb-[6px]">
				<h2 className="text-[26px] leading-[44px] text-[#131313] m-0 ">
					{__('Import Failed', 'themegrill-demo-importer')}
				</h2>
				<Info size={26} color="#E67E22" />
			</div>

			<p className="text-[15px] leading-[25px] text-[#6B6B6B] mt-0 mb-[16px] px-[30px]">
				{__(
					'The demo import could not be completed. Some content may have been partially imported.',
					'themegrill-demo-importer',
				)}
			</p>

			<p className="text-[15px] leading-[25px] text-[#6B6B6B] mt-0 mb-[32px] px-[30px]">
				{__(
					'Choose Try Again to remove the partially imported content and start the import from the beginning. If the problem continues, refer to our ',
					'themegrill-demo-importer',
				)}
				<a
					href="https://docs.themegrill.com/themegrill-demo-importer/"
					target="_blank"
					rel="noopener noreferrer"
					className="text-blue-600 hover:text-blue-800 underline"
				>
					{__('documentation', 'themegrill-demo-importer')}
				</a>
				{__('.', 'themegrill-demo-importer')}
			</p>

			{errorMessage && (
				<p className="text-[13px] leading-[20px] text-[#B91C1C] bg-[#FEF2F2] rounded-md py-[10px] px-[16px] mb-[32px] break-words text-left">
					{errorMessage}
				</p>
			)}
			{failure && onReportChange && (
				<ErrorReport failure={failure} report={report ?? null} onReportChange={onReportChange} />
			)}
			<div className="px-[49px]">
				<Button
					className="px-5 py-[15px] h-[51px] text-[15px] leading-[21px] text-[#FAFBFF] font-semibold rounded-md bg-[#2563EB] border-none w-full hover:bg-[#2563EB] cursor-pointer"
					onClick={handleTryAgain}
				>
					{__('Try Again', 'themegrill-demo-importer')}
				</Button>

				<DialogClose asChild>
					<Button
						className="mt-4 cursor-pointer text-[14px] text-[#6B6B6B] leading-[19px] border-0 bg-transparent font-normal w-full p-0 h-5 hover:bg-transparent hover:border-0"
						onClick={() =>
							router.navigate({
								to: '/',
								search: {
									search: undefined,
									builder: undefined,
									category: undefined,
								},
								replace: true,
							})
						}
					>
						{__('Cancel', 'themegrill-demo-importer')}
					</Button>
				</DialogClose>
			</div>
		</div>
	);
};

export default DialogImportFailed;
