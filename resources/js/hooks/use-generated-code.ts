import { useState } from 'react';

const CODE_MAX_LENGTH = 20;

/** "District I" → "DISTRICT-I". Mirrors HasGeneratedCode::codeFromName() on the server. */
export function codeFromName(name: string): string {
    return name
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .toUpperCase()
        .replace(/[^A-Z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, CODE_MAX_LENGTH)
        .replace(/-+$/, '');
}

/**
 * Name and code inputs where the code follows the name until it is edited by hand. Clearing the code
 * turns auto-fill back on. The server makes an auto-filled code unique (`code_generated`).
 */
export function useGeneratedCode(
    record: { name: string; code?: string } | null,
) {
    const [name, setName] = useState(record?.name ?? '');
    const [code, setCode] = useState(record?.code ?? '');
    const [codeEdited, setCodeEdited] = useState(
        record !== null && (record.code ?? '') !== '',
    );

    return {
        nameProps: {
            value: name,
            onChange: (event: { target: { value: string } }) => {
                setName(event.target.value);

                if (!codeEdited) {
                    setCode(codeFromName(event.target.value));
                }
            },
        },
        codeProps: {
            value: code,
            maxLength: CODE_MAX_LENGTH,
            onChange: (event: { target: { value: string } }) => {
                setCode(event.target.value.toUpperCase());
                setCodeEdited(event.target.value !== '');
            },
        },
        codeGenerated: codeEdited ? '0' : '1',
    };
}
