# ROADMAP

## Fase 0: reproducibilidad

- Objetivo: volver el plugin verificable y ejecutable de forma consistente en cualquier entorno de desarrollo.
- Entregables:
- `composer.json` con scripts de calidad.
- setup documentado para WordPress tests.
- pipeline minima con `php -l` y PHPUnit.
- Dependencias:
- ninguna; esta fase desbloquea a todas las demas.
- Riesgos:
- si se omite, cualquier remediacion posterior quedara sin red de seguridad.
- puede requerir ajustar bootstrap de tests y dependencias de entorno.

## Fase 1: estabilizacion

- Objetivo: bajar riesgo inmediato sin redisenar todavia el plugin.
- Entregables:
- carga condicional de assets publicos.
- eliminacion de defaults externos hardcodeados.
- manejo de errores mas robusto en create, edit y moderation.
- quick wins de documentacion operativa minima.
- Dependencias:
- Fase 0 completada o al menos parcialmente funcional para validar cambios.
- Riesgos:
- tocar handlers sin pruebas puede introducir regresiones.
- hay que evitar mezclar esta fase con refactors estructurales.

## Fase 2: cierre de producto

- Objetivo: cerrar contradicciones entre la promesa del plugin y el comportamiento real del flujo principal.
- Entregables:
- journey coherente de creacion frontend.
- resolucion explicita del alcance de edicion frontend.
- CTAs de home y comunidad unificados.
- Dependencias:
- Fase 1 para tener una base mas estable.
- Riesgos:
- si no se define bien el producto objetivo, se puede implementar trabajo que luego se descarte.
- existe dependencia conceptual con el modelo de permisos por comunidad.

## Fase 3: endurecimiento

- Objetivo: reducir acoplamiento y cerrar riesgos de autorizacion y operacion.
- Entregables:
- modelo de permisos por comunidad o decision formal de moderacion global.
- servicios o casos de uso para create, moderate, report y feed query.
- uninstall y politica de retencion consistentes.
- Dependencias:
- Fase 0 para pruebas.
- Fase 2 para evitar refactorizar un flujo de producto todavia inestable.
- Riesgos:
- esta fase toca nucleo de negocio y puede expandirse rapido si no se acota.
- cambiar permisos tarde pero sin criterio puede romper admin y AJAX al mismo tiempo.

## Fase 4: escalabilidad

- Objetivo: preparar el plugin para volumen, mayor complejidad funcional y evolucion sostenida.
- Entregables:
- estrategia para comentarios a gran escala.
- recalculo consistente de trending.
- observabilidad basica para operacion.
- Dependencias:
- Fase 3, porque primero hay que estabilizar dominio, permisos y flujo.
- Riesgos:
- optimizar antes de cerrar el modelo de negocio puede desperdiciar esfuerzo.
- cambios de performance sin medicion pueden mover el problema en lugar de resolverlo.
