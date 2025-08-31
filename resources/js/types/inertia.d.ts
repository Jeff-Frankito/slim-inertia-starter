export type Flash = { success?: string; error?: string } | null | undefined;
export type AuthUser = { id: number; name: string } | null | undefined;

export type SharedProps = {
  appName: string;
  flash?: Flash;
  auth?: AuthUser;
};

declare module '@inertiajs/core' {
  interface PageProps extends SharedProps {}
}

