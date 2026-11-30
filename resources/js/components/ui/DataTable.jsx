/**
 * Tabel dalam kartu (Hak Akses, Riwayat).
 * `columns`: [{ key, header, width, align?: 'left'|'center', truncate?, render?(row), title?(row) }]
 */
export default function DataTable({ columns, rows, rowKey = 'id', caption, emptyMessage = 'Tidak ada data.', headerClassName, cellClassName, rowClassName = 'h-[47px]', className = '' }) {
    const alignClass = (align) => (align === 'center' ? 'text-center' : 'text-left');

    return (
        <div className={`overflow-hidden rounded-table bg-surface ${className}`}>
            <table className="w-full table-fixed border-collapse">
                {caption ? <caption className="sr-only">{caption}</caption> : null}
                <colgroup>
                    {columns.map((column) => (
                        <col key={column.key} style={{ width: column.width }} />
                    ))}
                </colgroup>
                <thead>
                    <tr className="border-b-[0.5px] border-border-input">
                        {columns.map((column) => (
                            <th key={column.key} scope="col" className={`${headerClassName} ${alignClass(column.align)}`}>
                                {column.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.length ? (
                        rows.map((row) => (
                            <tr key={row[rowKey]} className={`border-b-[0.5px] border-border-input last:border-b-0 ${rowClassName}`}>
                                {columns.map((column) => {
                                    const content = column.render ? column.render(row) : row[column.key];
                                    return (
                                        <td key={column.key} className={`${cellClassName} ${alignClass(column.align)}`} title={column.truncate ? (column.title?.(row) ?? String(content)) : undefined}>
                                            {column.truncate ? <span className="block truncate">{content}</span> : content}
                                        </td>
                                    );
                                })}
                            </tr>
                        ))
                    ) : (
                        <tr>
                            <td colSpan={columns.length} className="px-4 py-10 text-center text-[13px] text-fg-muted">
                                {emptyMessage}
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}
