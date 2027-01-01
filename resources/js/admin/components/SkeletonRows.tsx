export const SkeletonRows = ({ columns }: { columns: number }) => (
	<>
		{Array.from({ length: 5 }, (_unusedRow, row) => (
			<tr key={row} aria-hidden="true">
				{Array.from({ length: columns }, (_unusedCell, cell) => (
					<td key={cell}>
						<div className="rs-skeleton is-line" />
					</td>
				))}
			</tr>
		))}
	</>
);
