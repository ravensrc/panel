import React from 'react';
import { PaginatedResult } from '@/api/http';
interface RenderFuncProps<T> {
    items: T[];
    isLastPage: boolean;
    isFirstPage: boolean;
}

interface Props<T> {
    data: PaginatedResult<T>;
    showGoToLast?: boolean;
    showGoToFirst?: boolean;
    onPageSelect: (page: number) => void;
    children: (props: RenderFuncProps<T>) => React.ReactNode;
}

function Pagination<T>({ data: { items, pagination }, onPageSelect, children }: Props<T>) {
    const isFirstPage = pagination.currentPage === 1;
    const isLastPage = pagination.currentPage >= pagination.totalPages;

    return (
        <>
            {children({ items, isFirstPage, isLastPage })}
            {pagination.totalPages > 1 && (
                <nav aria-label='Pagination' className='pages'>
                    <button disabled={isFirstPage} onClick={() => onPageSelect(pagination.currentPage - 1)}>
                        Previous
                    </button>
                    <span>
                        Page {pagination.currentPage} of {pagination.totalPages}
                    </span>
                    <button disabled={isLastPage} onClick={() => onPageSelect(pagination.currentPage + 1)}>
                        Next
                    </button>
                </nav>
            )}
        </>
    );
}

export default Pagination;
