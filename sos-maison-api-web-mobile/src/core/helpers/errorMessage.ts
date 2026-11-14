export function errorMessage(error: any, fallback = 'Une erreur est survenue.'): string {
  return error?.response?.data?.message || fallback;
}
