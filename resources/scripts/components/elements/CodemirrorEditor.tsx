import useLightTheme from '@/plugins/useLightTheme';
import React, { useRef, useEffect, useState } from 'react';
import CodeMirror from 'codemirror';
import styled from 'styled-components/macro';
import tw from 'twin.macro';
import modes from '@/modes';

import 'codemirror/lib/codemirror.css';
import 'codemirror/theme/ayu-mirage.css';
import 'codemirror/addon/edit/closebrackets';
import 'codemirror/addon/edit/closetag';
import 'codemirror/addon/edit/matchbrackets';
import 'codemirror/addon/edit/matchtags';
import 'codemirror/addon/edit/trailingspace';
import 'codemirror/addon/fold/foldcode';
import 'codemirror/addon/fold/foldgutter.css';
import 'codemirror/addon/fold/foldgutter';
import 'codemirror/addon/fold/brace-fold';
import 'codemirror/addon/fold/comment-fold';
import 'codemirror/addon/fold/indent-fold';
import 'codemirror/addon/fold/markdown-fold';
import 'codemirror/addon/fold/xml-fold';
import 'codemirror/addon/hint/css-hint';
import 'codemirror/addon/hint/html-hint';
import 'codemirror/addon/hint/javascript-hint';
import 'codemirror/addon/hint/show-hint.css';
import 'codemirror/addon/hint/show-hint';
import 'codemirror/addon/hint/sql-hint';
import 'codemirror/addon/hint/xml-hint';
import 'codemirror/addon/mode/simple';
import 'codemirror/addon/dialog/dialog.css';
import 'codemirror/addon/dialog/dialog';
import 'codemirror/addon/scroll/annotatescrollbar';
import 'codemirror/addon/scroll/scrollpastend';
import 'codemirror/addon/scroll/simplescrollbars.css';
import 'codemirror/addon/scroll/simplescrollbars';
import 'codemirror/addon/search/jump-to-line';
import 'codemirror/addon/search/match-highlighter';
import 'codemirror/addon/search/matchesonscrollbar.css';
import 'codemirror/addon/search/matchesonscrollbar';
import 'codemirror/addon/search/search';
import 'codemirror/addon/search/searchcursor';

const EditorContainer = styled.div`
    min-height: 16rem;
    height: calc(100vh - 20rem);
    ${tw`relative`};

    > div {
        ${tw`rounded h-full`};
    }

    .CodeMirror {
        font-size: 12px;
        line-height: 1.375rem;
    }

    .CodeMirror-linenumber {
        padding: 1px 12px 0 12px !important;
    }

    .CodeMirror-foldmarker {
        color: var(--muted);
        text-shadow: none;
        margin-left: 0.25rem;
        margin-right: 0.25rem;
    }
`;

export interface Props {
    style?: React.CSSProperties;
    initialContent?: string;
    mode: string;
    filename?: string;
    onModeChanged: (mode: string) => void;
    fetchContent: (callback: () => Promise<string>) => void;
    onContentSaved: () => void;
    onContentChanged?: (content: string) => void;
}

const modeLoaders: Record<string, () => Promise<unknown>> = {
    brainfuck: () => import('codemirror/mode/brainfuck/brainfuck'),
    clike: () => import('codemirror/mode/clike/clike'),
    css: () => import('codemirror/mode/css/css'),
    dart: () => import('codemirror/mode/dart/dart'),
    diff: () => import('codemirror/mode/diff/diff'),
    dockerfile: () => import('codemirror/mode/dockerfile/dockerfile'),
    erlang: () => import('codemirror/mode/erlang/erlang'),
    gfm: () => import('codemirror/mode/gfm/gfm'),
    go: () => import('codemirror/mode/go/go'),
    handlebars: () => import('codemirror/mode/handlebars/handlebars'),
    htmlembedded: () => import('codemirror/mode/htmlembedded/htmlembedded'),
    htmlmixed: () => import('codemirror/mode/htmlmixed/htmlmixed'),
    http: () => import('codemirror/mode/http/http'),
    javascript: () => import('codemirror/mode/javascript/javascript'),
    jsx: () => import('codemirror/mode/jsx/jsx'),
    julia: () => import('codemirror/mode/julia/julia'),
    lua: () => import('codemirror/mode/lua/lua'),
    markdown: () => import('codemirror/mode/markdown/markdown'),
    nginx: () => import('codemirror/mode/nginx/nginx'),
    perl: () => import('codemirror/mode/perl/perl'),
    php: () => import('codemirror/mode/php/php'),
    properties: () => import('codemirror/mode/properties/properties'),
    protobuf: () => import('codemirror/mode/protobuf/protobuf'),
    pug: () => import('codemirror/mode/pug/pug'),
    python: () => import('codemirror/mode/python/python'),
    rpm: () => import('codemirror/mode/rpm/rpm'),
    ruby: () => import('codemirror/mode/ruby/ruby'),
    rust: () => import('codemirror/mode/rust/rust'),
    sass: () => import('codemirror/mode/sass/sass'),
    shell: () => import('codemirror/mode/shell/shell'),
    smarty: () => import('codemirror/mode/smarty/smarty'),
    sql: () => import('codemirror/mode/sql/sql'),
    swift: () => import('codemirror/mode/swift/swift'),
    toml: () => import('codemirror/mode/toml/toml'),
    twig: () => import('codemirror/mode/twig/twig'),
    vue: () => import('codemirror/mode/vue/vue'),
    xml: () => import('codemirror/mode/xml/xml'),
    yaml: () => import('codemirror/mode/yaml/yaml'),
};

const findModeByFilename = (filename: string) => {
    for (let i = 0; i < modes.length; i++) {
        const info = modes[i];

        if (info.file && info.file.test(filename)) {
            return info;
        }
    }

    const dot = filename.lastIndexOf('.');
    const ext = dot > -1 && filename.substring(dot + 1, filename.length);

    if (ext) {
        for (let i = 0; i < modes.length; i++) {
            const info = modes[i];
            if (info.ext) {
                for (let j = 0; j < info.ext.length; j++) {
                    if (info.ext[j] === ext) {
                        return info;
                    }
                }
            }
        }
    }

    return undefined;
};

export default ({
    style,
    initialContent,
    filename,
    mode,
    fetchContent,
    onContentSaved,
    onModeChanged,
    onContentChanged,
}: Props) => {
    const [editor, setEditor] = useState<CodeMirror.Editor>();

    const ref = useRef<HTMLTextAreaElement>(null);

    useEffect(() => {
        const node = ref.current;
        if (!node) return;

        const e = CodeMirror.fromTextArea(node, {
            mode: 'text/plain',
            theme: 'ayu-mirage',
            indentUnit: 4,
            smartIndent: true,
            tabSize: 4,
            indentWithTabs: false,
            lineWrapping: true,
            lineNumbers: true,
            foldGutter: true,
            fixedGutter: true,
            scrollbarStyle: 'overlay',
            coverGutterNextToScrollbar: false,
            readOnly: false,
            showCursorWhenSelecting: false,
            autofocus: false,
            spellcheck: true,
            autocorrect: false,
            autocapitalize: false,
            lint: false,
            autoCloseBrackets: true,
            matchBrackets: true,
            gutters: ['CodeMirror-linenumbers', 'CodeMirror-foldgutter'],
        });

        setEditor(e);
        return () => e.toTextArea();
    }, []);

    useEffect(() => {
        if (filename === undefined) {
            return;
        }

        onModeChanged(findModeByFilename(filename)?.mime || 'text/plain');
    }, [filename]);

    useEffect(() => {
        if (!editor) return;
        const info = modes.find((item) => item.mime === mode || item.mimes?.includes(mode));
        const load = info && modeLoaders[info.mode];
        editor.setOption('mode', 'text/plain');
        if (!load) return;

        let current = true;
        load()
            .then(() => {
                if (current) editor.setOption('mode', mode);
            })
            .catch(() => {
                if (current) console.warn('Could not load syntax highlighting for this file.');
            });
        return () => {
            current = false;
        };
    }, [editor, mode]);

    useEffect(() => {
        if (editor) {
            editor.setValue(initialContent || '');
            // Reset the history so that "Ctrl+Z" doesn't delete the intial content
            // we just set above.
            editor.setHistory({ done: [], undone: [] });
        }
    }, [editor, initialContent]);

    useEffect(() => {
        if (!editor || !onContentChanged) return;

        const onChange = () => onContentChanged(editor.getValue());

        editor.on('change', onChange);

        return () => editor.off('change', onChange);
    }, [editor, onContentChanged]);

    useEffect(() => {
        if (!editor) {
            fetchContent(() => Promise.reject(new Error('no editor session has been configured')));
            return;
        }

        const shortcuts = {
            'Ctrl-S': () => onContentSaved(),
            'Cmd-S': () => onContentSaved(),
        };
        editor.addKeyMap(shortcuts);

        fetchContent(() => Promise.resolve(editor.getValue()));

        return () => editor.removeKeyMap(shortcuts);
    }, [editor, fetchContent, onContentSaved]);

    const light = useLightTheme();
    useEffect(() => {
        editor?.setOption('theme', light ? 'default' : 'ayu-mirage');
    }, [editor, light]);
    return (
        <EditorContainer style={style}>
            <textarea ref={ref} />
        </EditorContainer>
    );
};
