// Thin wrapper over navigator.credentials for the Laragear WebAuthn endpoints.
// The server speaks base64url strings; the browser API wants ArrayBuffers.

type Json = Record<string, any>;

const toBuffer = (value: string): ArrayBuffer => {
    const base64 = value.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(value.length / 4) * 4, '=');
    return Uint8Array.from(atob(base64), (c) => c.charCodeAt(0)).buffer;
};

const toBase64Url = (buffer: ArrayBuffer): string =>
    btoa(String.fromCharCode(...new Uint8Array(buffer)))
        .replace(/\+/g, '-')
        .replace(/\//g, '_')
        .replace(/=+$/, '');

export const passkeysSupported = () => typeof window.PublicKeyCredential !== 'undefined';

// Browser errors (cancelled prompt, no authenticator, ...) as a pt-BR message.
export function passkeyErrorMessage(e: unknown): string {
    console.error('[passkey]', e);
    if (e instanceof DOMException) {
        if (e.name === 'NotAllowedError' || e.name === 'AbortError') return 'Operação cancelada ou expirada.';
        if (e.name === 'InvalidStateError') return 'Esta chave de acesso já está cadastrada neste dispositivo.';
        if (e.name === 'SecurityError') {
            return `Endereço inválido para chave de acesso (${location.host}). Use um domínio ou localhost, em HTTPS fora do localhost.`;
        }
        if (e.name === 'NotSupportedError') return 'Este navegador ou autenticador não suporta este tipo de chave de acesso.';
    }
    return 'Não foi possível usar a chave de acesso.';
}

const withDescriptors = (list: Json[] | undefined) => list?.map((d) => ({ ...d, id: toBuffer(d.id) }));

// Prompts the user to create a passkey; returns the JSON body the server expects.
export async function createPasskey(options: Json): Promise<Json> {
    const credential = (await navigator.credentials.create({
        publicKey: {
            ...options,
            challenge: toBuffer(options.challenge),
            user: { ...options.user, id: toBuffer(options.user.id) },
            excludeCredentials: withDescriptors(options.excludeCredentials),
        } as PublicKeyCredentialCreationOptions,
    })) as PublicKeyCredential | null;
    if (!credential) throw new DOMException('No credential', 'NotAllowedError');

    const response = credential.response as AuthenticatorAttestationResponse;
    return {
        id: credential.id,
        rawId: toBase64Url(credential.rawId),
        type: credential.type,
        response: {
            clientDataJSON: toBase64Url(response.clientDataJSON),
            attestationObject: toBase64Url(response.attestationObject),
        },
    };
}

// Prompts the user to pick a passkey; returns the JSON body the server expects.
export async function getPasskey(options: Json): Promise<Json> {
    const credential = (await navigator.credentials.get({
        publicKey: {
            ...options,
            challenge: toBuffer(options.challenge),
            allowCredentials: withDescriptors(options.allowCredentials),
        } as PublicKeyCredentialRequestOptions,
    })) as PublicKeyCredential | null;
    if (!credential) throw new DOMException('No credential', 'NotAllowedError');

    const response = credential.response as AuthenticatorAssertionResponse;
    return {
        id: credential.id,
        rawId: toBase64Url(credential.rawId),
        type: credential.type,
        response: {
            authenticatorData: toBase64Url(response.authenticatorData),
            clientDataJSON: toBase64Url(response.clientDataJSON),
            signature: toBase64Url(response.signature),
            userHandle: response.userHandle ? toBase64Url(response.userHandle) : null,
        },
    };
}
