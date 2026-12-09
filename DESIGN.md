---
version: alpha
name: "TodoKeys"
description: "Una tienda de licencias digitales con un panel administrativo claro y funcional."
colors:
  primary: "#E8552E"
  dark: "#12141A"
  surface: "#1F2023"
  text: "#F4F3EE"
typography:
  sans:
    fontFamily: "Manrope, sans-serif"
  display:
    fontFamily: "Bricolage Grotesque, sans-serif"
rounded:
  DEFAULT: "0.5rem"
  lg: "0.75rem"
spacing:
  page-max: "80rem"
components:
  button: { }
  table: { }
  input: { }
---

# TodoKeys Design System

## Overview

La tienda usa superficies claras, tinta oscura y acentos coral. El panel administrativo paralelo usa un registro operativo oscuro: la prioridad es gestionar productos, licencias, pedidos y clientes con claridad.

El texto de la interfaz es español. El administrador debe poder trabajar con teclado y en pantallas estrechas sin perder acceso a sus tareas.

## Colors

El coral `#E8552E` identifica acciones principales y selección. Las superficies oscuras y la tinta clara distinguen el panel de la tienda. Los colores de éxito, advertencia y error conservan su significado de Filament.

## Typography

Manrope es la familia principal. Bricolage Grotesque se reserva para títulos de la tienda. Los datos, botones y formularios del panel usan una escala estable y legible.

## Layout

La navegación administrativa se agrupa por catálogo, ventas, clientes, contenido y sistema. Las tablas admiten navegación y filtros; en móvil la navegación se contrae.

## Elevation & Depth

La jerarquía se expresa con superficies y bordes discretos. Las sombras se reservan para elementos superpuestos.

## Shapes

Controles y paneles usan radios moderados y consistentes. El foco debe permanecer visible.

## Components

El panel utiliza los componentes y estados de Filament para formularios, tablas, acciones y notificaciones. Las reglas comerciales existentes siguen siendo la fuente de verdad.

### Contrato del panel administrativo

- El escritorio presenta métricas, ingresos y actividad; los módulos administrativos se abren dentro de `/admin`. Los enlaces de la dirección anterior redirigen al panel actual.
- Los formularios agrupan la información por tarea y muestran errores junto al campo. Las acciones destructivas o de envío requieren confirmación; las tablas ofrecen búsqueda y filtros cuando corresponde.
- Las claves secretas no se muestran al cargar configuración: un campo vacío conserva el valor guardado. Las vistas previas de correo usan datos ficticios.
- El tema vive en `public/css/admin-nuevo.css` y se aplica solo a Filament; no altera la tienda. Los componentes conservan foco visible, navegación con teclado y respeto por movimiento reducido.
- En pantallas estrechas la navegación se contrae y los formularios se redistribuyen sin cambiar el orden de las tareas. No se debe depender únicamente del color para comunicar un estado.

### Token ownership

Los estilos de tienda se mantienen en `resources/css`; el proveedor del panel define su color principal y su familia tipográfica. Este documento describe la identidad y no genera tokens.

La paleta opcional de tienda vive en `StorePalette` y los ajustes de apariencia. El adaptador `store-palette.css` consume variables `--store-{sección}-{rol}` únicamente cuando el administrador guarda una paleta; el panel Filament y los correos conservan sus colores propios.

## Do's and Don'ts

- Priorizar nombres y acciones claros sobre decoración.
- Preservar estados de carga, error y confirmación en las operaciones administrativas.
- No utilizar el coral como única señal de error o éxito.
- No modificar los datos comerciales para adaptar una pantalla.
